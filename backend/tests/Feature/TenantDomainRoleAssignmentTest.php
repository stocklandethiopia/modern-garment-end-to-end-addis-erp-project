<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TenantDomainRoleAssignmentTest extends TestCase
{
    private string $tenantId;

    private string $ownerId;

    private string $adminId;

    private string $memberId;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = DB::connection('pgsql_test_admin');
        $this->tenantId = (string) Str::uuid();
        $this->ownerId = (string) Str::uuid();
        $this->adminId = (string) Str::uuid();
        $this->memberId = (string) Str::uuid();
        $now = now();

        $admin->transaction(function () use ($admin, $now): void {
            $admin->table('tenants')->insert([
                'id' => $this->tenantId,
                'code' => 'CUSTOMER-ROLE-'.Str::upper(Str::random(8)),
                'name' => 'Customer role assignment tenant',
                'status' => 'ACTIVE',
                'locale' => 'en',
                'timezone' => 'Africa/Addis_Ababa',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $users = [];
            foreach ([
                [$this->ownerId, 'Customer Role Owner'],
                [$this->adminId, 'Customer Role Administrator'],
                [$this->memberId, 'Customer Master Data Manager'],
            ] as [$id, $name]) {
                $users[] = [
                    'id' => $id,
                    'name' => $name,
                    'email' => Str::lower(Str::slug($name)).'-'.Str::lower(Str::random(8)).'@example.test',
                    'password' => bcrypt('a-long-customer-role-test-password'),
                    'status' => 'ACTIVE',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            $admin->table('users')->insert($users);

            $memberships = [];
            foreach ([
                [$this->ownerId, 'OWNER'],
                [$this->adminId, 'ADMIN'],
                [$this->memberId, 'MEMBER'],
            ] as [$userId, $role]) {
                $memberships[] = [
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $this->tenantId,
                    'user_id' => $userId,
                    'membership_role' => $role,
                    'status' => 'ACTIVE',
                    'joined_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            $admin->table('tenant_memberships')->insert($memberships);
        });
    }

    private function actAs(string $userId): void
    {
        Sanctum::actingAs(User::query()->findOrFail($userId), ['tenant:select', 'erp:access']);
        $this->withHeader('X-Tenant-Id', $this->tenantId);
    }

    public function test_customer_master_role_request_is_pending_until_an_independent_tenant_owner_approves_it(): void
    {
        $this->actAs($this->adminId);

        $requested = $this->postJson('/api/v1/enterprise/domain-role-assignments', [
            'user_id' => $this->memberId,
            'role_code' => 'CUSTOMER_MASTER_DATA_MANAGER',
            'valid_from' => now()->toDateString(),
            'grant_reason' => 'The member is accountable for onboarding approved garment wholesale customer accounts.',
        ])->assertCreated()->assertJsonPath('data.status', 'PENDING');

        $assignmentId = $requested->json('data.id');
        $storedPending = DB::connection('pgsql_test_admin')
            ->table('tenant_domain_role_assignments')
            ->where('tenant_id', $this->tenantId)
            ->where('id', $assignmentId)
            ->first();

        self::assertNotNull($storedPending);
        self::assertSame('CUSTOMER_MASTER_DATA_MANAGER', $storedPending->role_code);
        self::assertSame('PENDING', $storedPending->status);
        self::assertNull($storedPending->approved_at);

        $this->actAs($this->ownerId);
        $this->postJson('/api/v1/enterprise/domain-role-assignments/'.$assignmentId.'/approve', [
            'reason' => 'The customer master data responsibility and segregation of duties were reviewed.',
        ])->assertOk()->assertJsonPath('data.status', 'ACTIVE');

        $storedActive = DB::connection('pgsql_test_admin')
            ->table('tenant_domain_role_assignments')
            ->where('tenant_id', $this->tenantId)
            ->where('id', $assignmentId)
            ->first();

        self::assertSame('ACTIVE', $storedActive->status);
        self::assertSame($this->ownerId, $storedActive->approved_by);
        self::assertNotNull($storedActive->approved_at);
    }

    public function test_customer_master_approver_role_is_in_the_authoritative_database_allowlist(): void
    {
        $this->actAs($this->adminId);

        $this->postJson('/api/v1/enterprise/domain-role-assignments', [
            'user_id' => $this->memberId,
            'role_code' => 'CUSTOMER_MASTER_DATA_APPROVER',
            'valid_from' => now()->toDateString(),
            'grant_reason' => 'The member will review account onboarding evidence and independently activate customer accounts.',
        ])->assertCreated()->assertJsonPath('data.role_code', 'CUSTOMER_MASTER_DATA_APPROVER');
    }

    public function test_customer_master_roles_cannot_be_requested_for_the_tenant_owner(): void
    {
        $this->actAs($this->adminId);

        $this->postJson('/api/v1/enterprise/domain-role-assignments', [
            'user_id' => $this->ownerId,
            'role_code' => 'CUSTOMER_MASTER_DATA_MANAGER',
            'valid_from' => now()->toDateString(),
            'grant_reason' => 'A role request to owner must be rejected because owner privileges are separate.',
        ])->assertUnprocessable();
    }
}
