<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('postgresql')]
class InitiativeVersionLifecycleTest extends TestCase
{
    private string $tenantId;

    private string $ownerId;

    private string $adminId;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = DB::connection('pgsql_test_admin');
        $now = now();
        $this->tenantId = (string) Str::uuid();
        $this->ownerId = (string) Str::uuid();
        $this->adminId = (string) Str::uuid();

        $admin->transaction(function () use ($admin, $now): void {
            $admin->table('tenants')->insert([
                'id' => $this->tenantId,
                'code' => 'INIT-VERSION-'.Str::upper(Str::random(8)),
                'name' => 'Initiative version lifecycle test tenant',
                'status' => 'ACTIVE',
                'locale' => 'en',
                'timezone' => 'Africa/Addis_Ababa',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $admin->table('users')->insert([
                [
                    'id' => $this->ownerId,
                    'name' => 'Initiative Sponsor',
                    'email' => 'initiative-owner-'.Str::lower(Str::random(8)).'@example.test',
                    'password' => Hash::make('initiative-version-test-password'),
                    'status' => 'ACTIVE',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'id' => $this->adminId,
                    'name' => 'Independent Portfolio Approver',
                    'email' => 'initiative-admin-'.Str::lower(Str::random(8)).'@example.test',
                    'password' => Hash::make('initiative-version-test-password'),
                    'status' => 'ACTIVE',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);

            $admin->table('tenant_memberships')->insert([
                [
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $this->tenantId,
                    'user_id' => $this->ownerId,
                    'membership_role' => 'OWNER',
                    'status' => 'ACTIVE',
                    'joined_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $this->tenantId,
                    'user_id' => $this->adminId,
                    'membership_role' => 'ADMIN',
                    'status' => 'ACTIVE',
                    'joined_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        });

        Sanctum::actingAs(User::query()->findOrFail($this->ownerId), ['tenant:select', 'erp:access']);
    }

    public function test_draft_revision_appends_a_new_immutable_snapshot_and_rejects_a_stale_version(): void
    {
        $initiativeId = $this->createInitiative('VERSIONED-01');
        $admin = DB::connection('pgsql_test_admin');
        $original = $admin->table('initiative_versions')
            ->where('tenant_id', $this->tenantId)
            ->where('initiative_id', $initiativeId)
            ->where('version_no', 1)
            ->value('snapshot');

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/revisions', [
                'expected_version' => 1,
                'change_reason' => 'Update the target consumer after the first structured market review.',
                'title' => 'Urban everyday collection — revised proposition',
                'target_consumer' => 'Urban adults seeking durable daily apparel',
            ])
            ->assertOk()
            ->assertJsonPath('data.current_version', 2)
            ->assertJsonPath('data.status', 'DRAFT')
            ->assertJsonPath('version', 2);

        self::assertSame(
            2,
            $admin->table('initiative_versions')
                ->where('tenant_id', $this->tenantId)
                ->where('initiative_id', $initiativeId)
                ->count(),
        );
        self::assertSame(
            $original,
            $admin->table('initiative_versions')
                ->where('tenant_id', $this->tenantId)
                ->where('initiative_id', $initiativeId)
                ->where('version_no', 1)
                ->value('snapshot'),
        );
        self::assertSame(
            'Urban everyday collection — revised proposition',
            json_decode(
                $admin->table('initiative_versions')
                    ->where('tenant_id', $this->tenantId)
                    ->where('initiative_id', $initiativeId)
                    ->where('version_no', 2)
                    ->value('snapshot'),
                true,
                512,
                JSON_THROW_ON_ERROR,
            )['title'],
        );
        self::assertSame(
            'INITIATIVE_VERSION_REVISED',
            $admin->table('audit_events')
                ->where('tenant_id', $this->tenantId)
                ->where('object_type', 'INITIATIVE')
                ->where('object_id', $initiativeId)
                ->orderByDesc('occurred_at')
                ->value('action'),
        );

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/revisions', [
                'expected_version' => 1,
                'change_reason' => 'This stale write must not overwrite version two.',
                'title' => 'Stale change',
            ])
            ->assertStatus(409);

        self::assertSame(
            2,
            $admin->table('initiative_versions')
                ->where('tenant_id', $this->tenantId)
                ->where('initiative_id', $initiativeId)
                ->count(),
        );
    }

    public function test_revision_is_limited_to_owner_or_tenant_administrator_and_to_draft_state(): void
    {
        $initiativeId = $this->createInitiative('VERSIONED-02');

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/submit', [])
            ->assertOk()
            ->assertJsonPath('data.status', 'SCREENING');

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/revisions', [
                'expected_version' => 1,
                'change_reason' => 'Attempt to revise after submission.',
                'title' => 'This is no longer a draft',
            ])
            ->assertUnprocessable();

        $secondInitiativeId = $this->createInitiative('VERSIONED-03');

        DB::connection('pgsql_test_admin')->table('tenant_memberships')
            ->where('tenant_id', $this->tenantId)
            ->where('user_id', $this->adminId)
            ->update(['membership_role' => 'MEMBER']);

        Sanctum::actingAs(User::query()->findOrFail($this->adminId), ['tenant:select', 'erp:access']);

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$secondInitiativeId.'/revisions', [
                'expected_version' => 1,
                'change_reason' => 'A non-approver member must not revise the sponsor proposal.',
                'title' => 'Unauthorized member revision',
            ])
            ->assertForbidden();
    }

    public function test_rejected_initiative_reopens_as_a_new_draft_version_with_an_append_only_decision(): void
    {
        $initiativeId = $this->createInitiative('VERSIONED-04');

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/submit', [])
            ->assertOk();

        Sanctum::actingAs(User::query()->findOrFail($this->adminId), ['tenant:select', 'erp:access']);

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/decisions', [
                'decision' => 'REJECT',
                'reason' => 'The current proposal does not fit the approved brand strategy.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'REJECTED');

        Sanctum::actingAs(User::query()->findOrFail($this->ownerId), ['tenant:select', 'erp:access']);

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/reopen', [
                'expected_version' => 1,
                'reason' => 'A new source-backed market opportunity justifies reconsidering the rejected proposal.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'DRAFT')
            ->assertJsonPath('data.current_version', 2)
            ->assertJsonPath('version', 2);

        $admin = DB::connection('pgsql_test_admin');
        $decisions = $admin->table('initiative_decisions')
            ->where('tenant_id', $this->tenantId)
            ->where('initiative_id', $initiativeId)
            ->orderBy('initiative_version')
            ->get();

        self::assertCount(2, $decisions);
        self::assertSame('REJECT', $decisions[0]->decision);
        self::assertSame('REOPEN', $decisions[1]->decision);
        self::assertSame(2, (int) $decisions[1]->initiative_version);
        self::assertSame($this->ownerId, $decisions[1]->decided_by);
        self::assertSame(
            2,
            $admin->table('initiative_versions')
                ->where('tenant_id', $this->tenantId)
                ->where('initiative_id', $initiativeId)
                ->count(),
        );
        self::assertSame(
            'INITIATIVE_REOPENED',
            $admin->table('audit_events')
                ->where('tenant_id', $this->tenantId)
                ->where('object_type', 'INITIATIVE')
                ->where('object_id', $initiativeId)
                ->orderByDesc('occurred_at')
                ->value('action'),
        );
    }

    public function test_the_actor_who_rejected_an_initiative_cannot_approve_its_reopening(): void
    {
        $initiativeId = $this->createInitiative('VERSIONED-05');

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/submit', [])
            ->assertOk();

        Sanctum::actingAs(User::query()->findOrFail($this->adminId), ['tenant:select', 'erp:access']);

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/decisions', [
                'decision' => 'PARK',
                'reason' => 'Defer until a suitable season and supporting evidence are available.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'PARKED');

        $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives/'.$initiativeId.'/reopen', [
                'expected_version' => 1,
                'reason' => 'The same approver cannot approve the reopening of this decision.',
            ])
            ->assertForbidden();

        self::assertSame(
            'PARKED',
            DB::connection('pgsql_test_admin')->table('initiatives')
                ->where('tenant_id', $this->tenantId)
                ->where('id', $initiativeId)
                ->value('status'),
        );
        self::assertSame(
            1,
            DB::connection('pgsql_test_admin')->table('initiative_versions')
                ->where('tenant_id', $this->tenantId)
                ->where('initiative_id', $initiativeId)
                ->count(),
        );
    }

    public function test_runtime_can_read_but_cannot_update_or_delete_append_only_initiative_decisions(): void
    {
        $privileges = DB::connection('pgsql_test_admin')->selectOne(
            "SELECT
                has_table_privilege('app_runtime', 'initiative_decisions', 'SELECT') AS can_read,
                has_table_privilege('app_runtime', 'initiative_decisions', 'INSERT') AS can_append,
                has_table_privilege('app_runtime', 'initiative_decisions', 'UPDATE') AS can_update,
                has_table_privilege('app_runtime', 'initiative_decisions', 'DELETE') AS can_delete",
        );

        self::assertTrue($privileges->can_read);
        self::assertTrue($privileges->can_append);
        self::assertFalse($privileges->can_update);
        self::assertFalse($privileges->can_delete);
    }

    public function test_runtime_cannot_change_initiative_content_without_an_exact_new_version_snapshot(): void
    {
        $initiativeId = $this->createInitiative('VERSIONED-06');

        try {
            DB::transaction(function () use ($initiativeId): void {
                DB::selectOne("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);
                DB::table('initiatives')
                    ->where('tenant_id', $this->tenantId)
                    ->where('id', $initiativeId)
                    ->update(['title' => 'Unversioned direct update']);
            });

            self::fail('The database must reject initiative content edits without a matching appended version.');
        } catch (QueryException) {
            // Expected: trigger enforces the version and snapshot invariant.
        }

        self::assertSame(
            1,
            DB::connection('pgsql_test_admin')->table('initiative_versions')
                ->where('tenant_id', $this->tenantId)
                ->where('initiative_id', $initiativeId)
                ->count(),
        );
    }

    private function createInitiative(string $code): string
    {
        $response = $this->withHeader('X-Tenant-Id', $this->tenantId)
            ->postJson('/api/v1/product/initiatives', [
                'code' => $code,
                'initiative_type' => 'NEW_COLLECTION',
                'title' => 'Collection proposal '.$code,
                'problem_statement' => 'A defined product opportunity requires a recorded decision.',
                'objective' => 'Validate a source-backed collection concept.',
                'target_market' => 'Ethiopia',
            ])
            ->assertCreated();

        return (string) $response->json('data.id');
    }
}
