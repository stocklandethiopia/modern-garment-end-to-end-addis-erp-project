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

    public function test_scoped_customer_approver_can_activate_only_the_customer_with_an_explicit_approve_grant(): void
    {
        $admin = DB::connection('pgsql_test_admin');
        $now = now();
        $grantedCustomerId = (string) Str::uuid();
        $ungrantedCustomerId = (string) Str::uuid();

        $admin->table('tenant_domain_role_assignments')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $this->tenantId,
            'user_id' => $this->memberId,
            'role_code' => 'CUSTOMER_MASTER_DATA_APPROVER',
            'scope_type' => 'TENANT',
            'scope_id' => null,
            'status' => 'ACTIVE',
            'valid_from' => now()->toDateString(),
            'valid_to' => null,
            'grant_reason' => 'Approved customer-master approver role for the scoped account activation test.',
            'granted_by' => $this->ownerId,
            'approved_by' => $this->ownerId,
            'approved_at' => $now,
            'revoked_by' => null,
            'revoked_at' => null,
            'revocation_reason' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ([$grantedCustomerId, $ungrantedCustomerId] as $index => $customerId) {
            $admin->table('customer_accounts')->insert([
                'id' => $customerId,
                'tenant_id' => $this->tenantId,
                'customer_code' => 'SCOPED-APPROVAL-'.($index + 1).'-'.Str::upper(Str::random(5)),
                'account_type' => 'BUSINESS',
                'legal_name' => 'Scoped Approval Customer '.($index + 1).' PLC',
                'display_name' => 'Scoped Approval Customer '.($index + 1),
                'country_code' => 'ET',
                'status' => 'DRAFT',
                'credit_status' => 'NOT_REVIEWED',
                'data_classification' => 'CONFIDENTIAL',
                'created_by' => $this->ownerId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $admin->table('customer_account_contacts')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $this->tenantId,
                'customer_account_id' => $customerId,
                'contact_code' => 'PRIMARY',
                'contact_type' => 'GENERAL',
                'contact_name' => 'Primary Customer Contact',
                'email' => 'primary-'.$index.'@scope.example.test',
                'phone_e164' => null,
                'is_primary' => true,
                'status' => 'ACTIVE',
                'created_by' => $this->ownerId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $admin->table('customer_account_addresses')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $this->tenantId,
                'customer_account_id' => $customerId,
                'address_code' => 'BILL-01',
                'address_type' => 'BILL_TO',
                'address_name' => 'Billing Office',
                'address_line1' => 'Bole Road',
                'address_line2' => null,
                'city' => 'Addis Ababa',
                'region' => 'Addis Ababa',
                'postal_code' => null,
                'country_code' => 'ET',
                'is_default' => true,
                'status' => 'ACTIVE',
                'created_by' => $this->ownerId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->actAs($this->ownerId);
        $this->putJson('/api/v1/enterprise/members/'.$this->memberId.'/access-scope-mode', [
            'scope_mode' => 'SCOPED',
            'reason' => 'Restrict customer activation to an explicitly approved customer account.',
        ])->assertOk();

        $this->postJson('/api/v1/enterprise/members/'.$this->memberId.'/access-scopes', [
            'scope_type' => 'CUSTOMER',
            'scope_id' => $grantedCustomerId,
            'permission_code' => 'APPROVE',
            'grant_reason' => 'Approve activation only for this customer account.',
        ])->assertCreated();

        $this->actAs($this->memberId);
        $this->postJson('/api/v1/distribution/customer-accounts/'.$grantedCustomerId.'/activate', [
            'reason' => 'The customer onboarding documents and primary contact were verified.',
        ])->assertOk()->assertJsonPath('data.status', 'ACTIVE');

        $this->postJson('/api/v1/distribution/customer-accounts/'.$ungrantedCustomerId.'/activate', [
            'reason' => 'This account has valid onboarding evidence but no approval scope.',
        ])->assertForbidden();

        $statuses = $admin->table('customer_accounts')
            ->where('tenant_id', $this->tenantId)
            ->whereIn('id', [$grantedCustomerId, $ungrantedCustomerId])
            ->orderBy('customer_code')
            ->pluck('status')
            ->all();

        self::assertSame(['ACTIVE', 'DRAFT'], $statuses);
    }

}
