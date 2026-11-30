<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InitiativeConditionalApprovalTest extends TestCase
{
    private string $tenantId;

    private string $otherTenantId;

    private string $ownerId;

    private string $conditionalApproverId;

    private string $independentReviewerId;

    private string $otherTenantOwnerId;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = DB::connection('pgsql_test_admin');
        $now = now();
        $this->tenantId = (string) Str::uuid();
        $this->otherTenantId = (string) Str::uuid();
        $this->ownerId = (string) Str::uuid();
        $this->conditionalApproverId = (string) Str::uuid();
        $this->independentReviewerId = (string) Str::uuid();
        $this->otherTenantOwnerId = (string) Str::uuid();

        $admin->transaction(function () use ($admin, $now): void {
            foreach ([$this->tenantId => 'CONDITION-TEST-1', $this->otherTenantId => 'CONDITION-TEST-2'] as $tenantId => $code) {
                $admin->table('tenants')->insert([
                    'id' => $tenantId,
                    'code' => $code.'-'.Str::upper(Str::random(6)),
                    'name' => $code,
                    'status' => 'ACTIVE',
                    'locale' => 'en',
                    'timezone' => 'Africa/Addis_Ababa',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $users = [
                [$this->ownerId, 'Initiative Owner', 'conditional-owner'],
                [$this->conditionalApproverId, 'Conditional Approver', 'conditional-approver'],
                [$this->independentReviewerId, 'Independent Reviewer', 'condition-reviewer'],
                [$this->otherTenantOwnerId, 'Other Tenant Owner', 'other-conditional-owner'],
            ];

            foreach ($users as [$id, $name, $prefix]) {
                $admin->table('users')->insert([
                    'id' => $id,
                    'name' => $name,
                    'email' => $prefix.'-'.Str::lower(Str::random(10)).'@example.test',
                    'password' => Hash::make('a-long-test-password'),
                    'status' => 'ACTIVE',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $memberships = [
                [$this->tenantId, $this->ownerId, 'OWNER'],
                [$this->tenantId, $this->conditionalApproverId, 'ADMIN'],
                [$this->tenantId, $this->independentReviewerId, 'ADMIN'],
                [$this->otherTenantId, $this->otherTenantOwnerId, 'OWNER'],
            ];

            foreach ($memberships as [$tenantId, $userId, $role]) {
                $admin->table('tenant_memberships')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenantId,
                    'user_id' => $userId,
                    'membership_role' => $role,
                    'status' => 'ACTIVE',
                    'joined_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });

        Sanctum::actingAs(User::query()->findOrFail($this->ownerId), ['tenant:select', 'erp:access']);
    }

    public function test_conditional_approval_requires_actions_and_review_date_without_partial_writes(): void
    {
        $initiativeId = $this->createAssessmentInitiative('CAP31-REQUIRED-01');
        Sanctum::actingAs(User::query()->findOrFail($this->conditionalApproverId), ['tenant:select', 'erp:access']);

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/decisions', [
                'decision' => 'APPROVE_CONDITIONAL',
                'reason' => 'Approval depends on documented commercial and quality actions.',
                'actions' => ['Provide the approved quality report'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('review_date');

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/decisions', [
                'decision' => 'APPROVE_CONDITIONAL',
                'reason' => 'Approval depends on documented commercial and quality actions.',
                'actions' => [],
                'review_date' => now()->addDays(14)->toDateString(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('actions');

        $initiative = DB::connection('pgsql_test_admin')->table('initiatives')
            ->where('tenant_id', $this->tenantId)
            ->where('id', $initiativeId)
            ->first();

        $this->assertSame('ASSESSMENT', $initiative->status);
        $this->assertSame(0, DB::connection('pgsql_test_admin')->table('initiative_conditions')
            ->where('tenant_id', $this->tenantId)
            ->where('initiative_id', $initiativeId)
            ->count());
        $this->assertSame(0, DB::connection('pgsql_test_admin')->table('initiative_decisions')
            ->where('tenant_id', $this->tenantId)
            ->where('initiative_id', $initiativeId)
            ->where('decision', 'APPROVE_CONDITIONAL')
            ->count());
    }

    public function test_conditions_require_owner_evidence_and_independent_verification_before_final_approval(): void
    {
        $initiativeId = $this->createAssessmentInitiative('CAP31-FULFILL-01');
        Sanctum::actingAs(User::query()->findOrFail($this->conditionalApproverId), ['tenant:select', 'erp:access']);

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/decisions', [
                'decision' => 'APPROVE_CONDITIONAL',
                'reason' => 'The opportunity is suitable only after the two named pre-development checks are completed.',
                'actions' => [
                    'Attach the independently reviewed quality assessment',
                    'Provide the approved wholesale margin reconciliation',
                ],
                'review_date' => now()->addDays(21)->toDateString(),
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'CONDITIONALLY_APPROVED');

        $detail = $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->getJson('/api/v1/product/initiatives/'.$initiativeId)
            ->assertOk()
            ->assertJsonCount(2, 'conditions');

        $conditions = $detail->json('conditions');
        $firstId = $conditions[0]['id'];
        $secondId = $conditions[1]['id'];

        Sanctum::actingAs(User::query()->findOrFail($this->ownerId), ['tenant:select', 'erp:access']);
        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/conditions/'.$firstId.'/evidence', [
                'evidence_reference' => 'document-reference://quality/assessment-001',
                'evidence_summary' => 'The quality assessment confirms that the mandatory product checks are complete.',
                'submission_reason' => 'Submitting the independent quality evidence for the approved condition.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'SUBMITTED');

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/conditions/'.$firstId.'/decisions', [
                'decision' => 'VERIFY',
                'reason' => 'The initiative creator cannot independently verify their own evidence.',
            ])
            ->assertForbidden();

        Sanctum::actingAs(User::query()->findOrFail($this->conditionalApproverId), ['tenant:select', 'erp:access']);
        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/conditions/'.$firstId.'/decisions', [
                'decision' => 'VERIFY',
                'reason' => 'The original conditional approver cannot verify the condition they imposed.',
            ])
            ->assertForbidden();

        Sanctum::actingAs(User::query()->findOrFail($this->independentReviewerId), ['tenant:select', 'erp:access']);
        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/conditions/'.$firstId.'/decisions', [
                'decision' => 'VERIFY',
                'reason' => 'The quality evidence matches the condition and is accepted.',
            ])
            ->assertOk()
            ->assertJsonPath('data.initiative.status', 'CONDITIONALLY_APPROVED');

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/conditions/'.$secondId.'/evidence', [
                'evidence_reference' => 'finance-record://wholesale/margin-reconciliation-001',
                'evidence_summary' => 'The wholesale margin reconciliation uses the approved effective price and cost assumptions.',
                'submission_reason' => 'Submitting the reviewed wholesale margin evidence for verification.',
            ])
            ->assertForbidden();

        Sanctum::actingAs(User::query()->findOrFail($this->ownerId), ['tenant:select', 'erp:access']);
        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/conditions/'.$secondId.'/evidence', [
                'evidence_reference' => 'finance-record://wholesale/margin-reconciliation-001',
                'evidence_summary' => 'The wholesale margin reconciliation uses the approved effective price and cost assumptions.',
                'submission_reason' => 'Submitting the reviewed wholesale margin evidence for verification.',
            ])
            ->assertOk();

        Sanctum::actingAs(User::query()->findOrFail($this->independentReviewerId), ['tenant:select', 'erp:access']);
        $finalReason = 'The independently reviewed margin reconciliation satisfies the remaining condition.';
        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/conditions/'.$secondId.'/decisions', [
                'decision' => 'VERIFY',
                'reason' => $finalReason,
            ])
            ->assertOk()
            ->assertJsonPath('data.initiative.status', 'APPROVED');

        // A retry by the same verifier with the identical decision is a no-op.
        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/conditions/'.$secondId.'/decisions', [
                'decision' => 'VERIFY',
                'reason' => $finalReason,
            ])
            ->assertOk()
            ->assertJsonPath('data.initiative.status', 'APPROVED');

        $this->assertSame(1, DB::connection('pgsql_test_admin')->table('initiative_decisions')
            ->where('tenant_id', $this->tenantId)
            ->where('initiative_id', $initiativeId)
            ->where('decision', 'CONDITIONS_FULFILLED_APPROVED')
            ->count());
        $this->assertSame(1, DB::connection('pgsql_test_admin')->table('integration_outbox_events')
            ->where('tenant_id', $this->tenantId)
            ->where('event_type', 'INITIATIVE_CONDITIONS_FULFILLED')
            ->where('aggregate_id', $initiativeId)
            ->count());
        $this->assertSame(3, DB::connection('pgsql_test_admin')->table('initiative_condition_events')
            ->where('tenant_id', $this->tenantId)
            ->where('condition_id', $firstId)
            ->count());
        $this->assertSame(3, DB::connection('pgsql_test_admin')->table('initiative_condition_events')
            ->where('tenant_id', $this->tenantId)
            ->where('condition_id', $secondId)
            ->count());
    }

    public function test_returned_condition_can_be_resubmitted_and_other_tenants_cannot_access_it(): void
    {
        $initiativeId = $this->createAssessmentInitiative('CAP31-RETURN-01');
        Sanctum::actingAs(User::query()->findOrFail($this->conditionalApproverId), ['tenant:select', 'erp:access']);

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/decisions', [
                'decision' => 'APPROVE_CONDITIONAL',
                'reason' => 'The proposal requires one verifiable customer-channel evidence record.',
                'actions' => ['Attach the customer-channel acceptance evidence'],
                'review_date' => now()->addDays(14)->toDateString(),
            ])
            ->assertOk();

        $conditionId = $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->getJson('/api/v1/product/initiatives/'.$initiativeId)
            ->assertOk()
            ->json('conditions.0.id');

        Sanctum::actingAs(User::query()->findOrFail($this->ownerId), ['tenant:select', 'erp:access']);
        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/conditions/'.$conditionId.'/evidence', [
                'evidence_reference' => 'customer-record://acceptance/initial',
                'evidence_summary' => 'Initial evidence is incomplete because the customer scope is not identified.',
                'submission_reason' => 'Submitting the first version for review and correction.',
            ])
            ->assertOk();

        Sanctum::actingAs(User::query()->findOrFail($this->independentReviewerId), ['tenant:select', 'erp:access']);
        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/conditions/'.$conditionId.'/decisions', [
                'decision' => 'RETURN',
                'reason' => 'The evidence must identify the precise customer account and channel.',
            ])
            ->assertOk()
            ->assertJsonPath('data.condition.status', 'RETURNED');

        Sanctum::actingAs(User::query()->findOrFail($this->ownerId), ['tenant:select', 'erp:access']);
        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/conditions/'.$conditionId.'/evidence', [
                'evidence_reference' => 'customer-record://account/wholesale-eth-001',
                'evidence_summary' => 'The record identifies the approved wholesale account and its channel acceptance.',
                'submission_reason' => 'Resubmitting with the exact customer account and channel evidence.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'SUBMITTED');

        Sanctum::actingAs(User::query()->findOrFail($this->independentReviewerId), ['tenant:select', 'erp:access']);
        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/conditions/'.$conditionId.'/decisions', [
                'decision' => 'VERIFY',
                'reason' => 'The revised evidence now identifies the account and approved channel.',
            ])
            ->assertOk()
            ->assertJsonPath('data.initiative.status', 'APPROVED');

        Sanctum::actingAs(User::query()->findOrFail($this->otherTenantOwnerId), ['tenant:select', 'erp:access']);
        $this->withHeader('X-Tenant-Id', $this->otherTenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/conditions/'.$conditionId.'/evidence', [
                'evidence_reference' => 'other-tenant://forbidden',
                'evidence_summary' => 'Another tenant must never be able to access this evidence.',
                'submission_reason' => 'This cross-tenant command must be rejected.',
            ])
            ->assertNotFound();

        $events = DB::connection('pgsql_test_admin')->table('initiative_condition_events')
            ->where('tenant_id', $this->tenantId)
            ->where('condition_id', $conditionId)
            ->orderBy('occurred_at')
            ->get();

        $this->assertSame(['CREATED', 'EVIDENCE_SUBMITTED', 'RETURNED', 'EVIDENCE_SUBMITTED', 'VERIFIED'], $events->pluck('event_type')->all());
    }

    public function test_database_guards_prevent_direct_conditional_status_and_reviewer_bypasses(): void
    {
        $initiativeId = $this->createAssessmentInitiative('CAP31-DB-GUARD-01');
        Sanctum::actingAs(User::query()->findOrFail($this->conditionalApproverId), ['tenant:select', 'erp:access']);

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/decisions', [
                'decision' => 'APPROVE_CONDITIONAL',
                'reason' => 'This conditional decision must remain bound to its full condition set.',
                'actions' => ['Attach the independently reviewed quality release evidence'],
                'review_date' => now()->addDays(14)->toDateString(),
            ])
            ->assertOk();

        $conditionId = $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->getJson('/api/v1/product/initiatives/'.$initiativeId)
            ->assertOk()
            ->json('conditions.0.id');

        // A runtime user cannot set the status directly without a conditional
        // decision and its matching persisted condition records.
        try {
            DB::connection('pgsql')->transaction(function () use ($initiativeId): void {
                DB::connection('pgsql')->selectOne(
                    "SELECT set_config('app.current_tenant_id', ?, true)",
                    [$this->tenantId],
                );
                DB::connection('pgsql')->selectOne(
                    "SELECT set_config('app.current_user_id', ?, true)",
                    [$this->conditionalApproverId],
                );
                DB::connection('pgsql')->table('initiatives')
                    ->where('tenant_id', $this->tenantId)
                    ->where('id', $initiativeId)
                    ->update(['status' => 'ASSESSMENT']);
                DB::connection('pgsql')->table('initiatives')
                    ->where('tenant_id', $this->tenantId)
                    ->where('id', $initiativeId)
                    ->update(['status' => 'CONDITIONALLY_APPROVED']);
            });
            $this->fail('A direct status change without all required condition rows must be rejected.');
        } catch (QueryException) {
            $this->assertSame('CONDITIONALLY_APPROVED', DB::connection('pgsql_test_admin')
                ->table('initiatives')
                ->where('tenant_id', $this->tenantId)
                ->where('id', $initiativeId)
                ->value('status'));
        }

        Sanctum::actingAs(User::query()->findOrFail($this->ownerId), ['tenant:select', 'erp:access']);
        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/conditions/'.$conditionId.'/evidence', [
                'evidence_reference' => 'quality-record://conditional/approved-test',
                'evidence_summary' => 'The owner submitted the quality release evidence required by the original conditional decision.',
                'submission_reason' => 'Submitting evidence for the independently assigned condition reviewer.',
            ])
            ->assertOk();

        // Even with an active admin identity, the original conditional approver
        // cannot bypass the domain service by writing VERIFIED directly.
        try {
            DB::connection('pgsql')->transaction(function () use ($conditionId): void {
                DB::connection('pgsql')->selectOne(
                    "SELECT set_config('app.current_tenant_id', ?, true)",
                    [$this->tenantId],
                );
                DB::connection('pgsql')->selectOne(
                    "SELECT set_config('app.current_user_id', ?, true)",
                    [$this->conditionalApproverId],
                );
                DB::connection('pgsql')->table('initiative_conditions')
                    ->where('tenant_id', $this->tenantId)
                    ->where('id', $conditionId)
                    ->update([
                        'status' => 'VERIFIED',
                        'reviewed_by' => $this->conditionalApproverId,
                        'reviewed_at' => now(),
                        'review_reason' => 'The original conditional approver attempted a direct bypass.',
                        'updated_at' => now(),
                    ]);
            });
            $this->fail('The original conditional approver must not verify a condition directly.');
        } catch (QueryException) {
            $this->assertSame('SUBMITTED', DB::connection('pgsql_test_admin')
                ->table('initiative_conditions')
                ->where('tenant_id', $this->tenantId)
                ->where('id', $conditionId)
                ->value('status'));
        }
    }

    public function test_condition_tables_force_rls_and_runtime_grants_preserve_immutable_history(): void
    {
        $initiativeId = $this->createAssessmentInitiative('CAP31-RLS-01');
        Sanctum::actingAs(User::query()->findOrFail($this->conditionalApproverId), ['tenant:select', 'erp:access']);

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/decisions', [
                'decision' => 'APPROVE_CONDITIONAL',
                'reason' => 'The approved proposal requires a final quality record.',
                'actions' => ['Attach the final quality release report'],
                'review_date' => now()->addDays(14)->toDateString(),
            ])
            ->assertOk();

        $conditionId = $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->getJson('/api/v1/product/initiatives/'.$initiativeId)
            ->assertOk()
            ->json('conditions.0.id');

        $admin = DB::connection('pgsql_test_admin');
        $rows = $admin->select(
            "SELECT c.relname, c.relrowsecurity, c.relforcerowsecurity
             FROM pg_class c
             JOIN pg_namespace n ON n.oid = c.relnamespace
             WHERE n.nspname = 'public'
               AND c.relname IN ('initiative_conditions', 'initiative_condition_events')
             ORDER BY c.relname",
        );
        $this->assertCount(2, $rows);
        foreach ($rows as $row) {
            $this->assertTrue($row->relrowsecurity);
            $this->assertTrue($row->relforcerowsecurity);
        }

        $privileges = $admin->selectOne(
            "SELECT
                has_table_privilege('app_runtime', 'initiative_conditions', 'SELECT') AS can_read_conditions,
                has_table_privilege('app_runtime', 'initiative_conditions', 'INSERT') AS can_create_conditions,
                has_column_privilege('app_runtime', 'initiative_conditions', 'status', 'UPDATE') AS can_transition_conditions,
                has_column_privilege('app_runtime', 'initiative_conditions', 'condition_text', 'UPDATE') AS can_rewrite_condition,
                has_table_privilege('app_runtime', 'initiative_conditions', 'DELETE') AS can_delete_conditions,
                has_table_privilege('app_runtime', 'initiative_condition_events', 'INSERT') AS can_append_events,
                has_table_privilege('app_runtime', 'initiative_condition_events', 'UPDATE') AS can_rewrite_events,
                has_table_privilege('app_runtime', 'initiative_condition_events', 'DELETE') AS can_delete_events",
        );

        $this->assertTrue($privileges->can_read_conditions);
        $this->assertTrue($privileges->can_create_conditions);
        $this->assertTrue($privileges->can_transition_conditions);
        $this->assertFalse($privileges->can_rewrite_condition);
        $this->assertFalse($privileges->can_delete_conditions);
        $this->assertTrue($privileges->can_append_events);
        $this->assertFalse($privileges->can_rewrite_events);
        $this->assertFalse($privileges->can_delete_events);

        $eventId = $admin->table('initiative_condition_events')
            ->where('tenant_id', $this->tenantId)
            ->where('condition_id', $conditionId)
            ->value('id');

        try {
            $admin->table('initiative_condition_events')->where('id', $eventId)->update(['details' => json_encode(['tampered' => true], JSON_THROW_ON_ERROR)]);
            $this->fail('Condition event history must reject updates.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }

        try {
            $admin->table('initiative_condition_events')->where('id', $eventId)->delete();
            $this->fail('Condition event history must reject deletes.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
    }

    private function createAssessmentInitiative(string $code): string
    {
        Sanctum::actingAs(User::query()->findOrFail($this->ownerId), ['tenant:select', 'erp:access']);
        $create = $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives', [
                'code' => $code,
                'initiative_type' => 'NEW_COLLECTION',
                'title' => 'Conditional approval test initiative',
                'problem_statement' => 'A commercial proposal requires independently verifiable evidence.',
                'objective' => 'Reach the approved initiative assessment state for condition tests.',
                'target_market' => 'Ethiopia',
                'target_consumer' => 'Urban adults',
            ])
            ->assertCreated();

        $initiativeId = $create->json('data.id');

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/submit', [])
            ->assertOk()
            ->assertJsonPath('data.status', 'SCREENING');

        Sanctum::actingAs(User::query()->findOrFail($this->conditionalApproverId), ['tenant:select', 'erp:access']);
        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/decisions', [
                'decision' => 'APPROVE_RESEARCH',
                'reason' => 'The proposal is suitable for structured market research.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'RESEARCH');

        Sanctum::actingAs(User::query()->findOrFail($this->ownerId), ['tenant:select', 'erp:access']);
        $source = $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/insight-sources', [
                'source_type' => 'STORE_OBSERVATION',
                'source_name' => 'Conditional approval test source',
                'source_reference' => 'internal-research://conditional-approval/'.$code,
                'capture_method' => 'STRUCTURED_STORE_OBSERVATION',
                'geography' => 'Addis Ababa',
                'reliability_score' => 0.90,
                'permitted_use_basis' => 'Aggregated test research with no personal consumer identifiers.',
            ])
            ->assertCreated();

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/market-insights', [
                'source_id' => $source->json('data.id'),
                'initiative_id' => $initiativeId,
                'insight_type' => 'OBSERVED_FACT',
                'title' => 'Conditional approval evidence',
                'summary' => 'A sourced observation provides the minimum evidence needed to enter assessment.',
                'observed_at' => now()->subDay()->toIso8601String(),
                'geography' => 'Addis Ababa',
                'target_segment' => 'Urban adults',
                'channel_code' => 'OWN_RETAIL',
                'category_code' => 'CASUALWEAR',
                'sample_size' => 10,
                'denominator' => 20,
                'confidence' => 0.80,
                'privacy_basis' => 'Aggregated test research with no personal identifiers.',
            ])
            ->assertCreated();

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/advance-to-assessment', [])
            ->assertOk()
            ->assertJsonPath('data.status', 'ASSESSMENT');

        return $initiativeId;
    }
}
