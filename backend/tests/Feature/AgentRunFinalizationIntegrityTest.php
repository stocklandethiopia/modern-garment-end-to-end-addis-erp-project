<?php

namespace Tests\Feature;

use App\Services\Agents\AgentGovernanceService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('postgresql')]
class AgentRunFinalizationIntegrityTest extends TestCase
{
    private string $tenantId;

    private string $initiatorId;

    private string $otherActorId;

    private string $runId;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = DB::connection('pgsql_test_admin');
        $now = now();
        $this->tenantId = (string) Str::uuid();
        $this->initiatorId = (string) Str::uuid();
        $this->otherActorId = (string) Str::uuid();
        $this->runId = (string) Str::uuid();

        $admin->transaction(function () use ($admin, $now): void {
            $admin->table('tenants')->insert([
                'id' => $this->tenantId,
                'code' => 'AGENT-'.Str::upper(Str::random(8)),
                'name' => 'Agent finalization integrity tenant',
                'status' => 'ACTIVE',
                'locale' => 'en',
                'timezone' => 'Africa/Addis_Ababa',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $admin->table('users')->insert([
                [
                    'id' => $this->initiatorId,
                    'name' => 'Agent Run Initiator',
                    'email' => 'agent-initiator-'.Str::lower(Str::random(8)).'@example.test',
                    'password' => Hash::make('agent-run-integrity-password'),
                    'status' => 'ACTIVE',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'id' => $this->otherActorId,
                    'name' => 'Different Tenant Actor',
                    'email' => 'agent-other-'.Str::lower(Str::random(8)).'@example.test',
                    'password' => Hash::make('agent-run-integrity-password'),
                    'status' => 'ACTIVE',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);

            $admin->table('tenant_memberships')->insert([
                [
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $this->tenantId,
                    'user_id' => $this->initiatorId,
                    'membership_role' => 'OWNER',
                    'status' => 'ACTIVE',
                    'joined_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $this->tenantId,
                    'user_id' => $this->otherActorId,
                    'membership_role' => 'MEMBER',
                    'status' => 'ACTIVE',
                    'joined_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);

            $admin->table('agent_run_audits')->insert([
                'id' => $this->runId,
                'tenant_id' => $this->tenantId,
                'run_key' => 'RUN-'.Str::upper(Str::random(10)),
                'agent_code' => 'QUALITY_ASSISTANT',
                'workflow_code' => 'INSPECTION_PREPARATION',
                'provider_code' => 'TEST_PROVIDER',
                'model_code' => 'TEST_MODEL',
                'model_version' => '1',
                'execution_mode' => 'DRAFT',
                'risk_tier' => 'A1',
                'input_sha256' => str_repeat('a', 64),
                'context_references' => json_encode([], JSON_THROW_ON_ERROR),
                'tool_trace' => json_encode([], JSON_THROW_ON_ERROR),
                'policy_snapshot' => json_encode([], JSON_THROW_ON_ERROR),
                'token_usage' => json_encode([], JSON_THROW_ON_ERROR),
                'status' => 'STARTED',
                'started_by' => $this->initiatorId,
                'started_at' => $now,
                'created_at' => $now,
            ]);
        });
    }

    public function test_only_the_authenticated_initiator_can_finalize_a_tenant_run(): void
    {
        $service = app(AgentGovernanceService::class);

        try {
            DB::transaction(function () use ($service): void {
                DB::selectOne("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);
                $service->finishRun(
                    $this->tenantId,
                    $this->otherActorId,
                    $this->runId,
                    'SUCCEEDED',
                    str_repeat('b', 64),
                    ['input_tokens' => 12],
                    [],
                );
            });

            self::fail('A different member of the same tenant must not finalize another actor\'s run.');
        } catch (ValidationException) {
            // Expected: run finalization is bound to the initiating actor.
        }

        self::assertSame(
            'STARTED',
            DB::connection('pgsql_test_admin')->table('agent_run_audits')
                ->where('tenant_id', $this->tenantId)->where('id', $this->runId)->value('status'),
        );
    }

    public function test_identical_finalization_retry_is_idempotent_and_conflicting_retry_is_rejected(): void
    {
        $service = app(AgentGovernanceService::class);
        $finalize = function (array $usage, array $toolTrace) use ($service): object {
            return DB::transaction(function () use ($service, $usage, $toolTrace): object {
                DB::selectOne("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);

                return $service->finishRun(
                    $this->tenantId,
                    $this->initiatorId,
                    $this->runId,
                    'SUCCEEDED',
                    str_repeat('c', 64),
                    $usage,
                    $toolTrace,
                );
            });
        };

        $first = $finalize(
            ['input_tokens' => 17, 'output_tokens' => 9],
            [['capability' => 'read_quality_context', 'result' => 'ALLOWED']],
        );
        $completedAt = $first->completed_at;
        $retry = $finalize(
            ['output_tokens' => 9, 'input_tokens' => 17],
            [['result' => 'ALLOWED', 'capability' => 'read_quality_context']],
        );

        self::assertSame('SUCCEEDED', $first->status);
        self::assertSame($completedAt, $retry->completed_at);

        try {
            DB::transaction(function () use ($service): void {
                DB::selectOne("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);
                $service->finishRun(
                    $this->tenantId,
                    $this->initiatorId,
                    $this->runId,
                    'SUCCEEDED',
                    str_repeat('d', 64),
                    ['input_tokens' => 17, 'output_tokens' => 9],
                    [['capability' => 'read_quality_context', 'result' => 'ALLOWED']],
                );
            });

            self::fail('A retry with a different output hash must be rejected.');
        } catch (ValidationException) {
            // Expected: final audit record is immutable.
        }

        self::assertSame(
            str_repeat('c', 64),
            DB::connection('pgsql_test_admin')->table('agent_run_audits')
                ->where('tenant_id', $this->tenantId)->where('id', $this->runId)->value('output_sha256'),
        );
    }
}
