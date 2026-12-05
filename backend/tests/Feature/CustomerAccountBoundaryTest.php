<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerAccountBoundaryTest extends TestCase
{
    private string $tenantId;

    private string $ownerId;

    private string $managerId;

    private string $approverId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantId = (string) Str::uuid();
        $this->ownerId = (string) Str::uuid();
        $this->managerId = (string) Str::uuid();
        $this->approverId = (string) Str::uuid();
        $now = now();
        $admin = DB::connection('pgsql_test_admin');

        $admin->transaction(function () use ($admin, $now): void {
            $admin->table('tenants')->insert([
                'id' => $this->tenantId,
                'code' => 'CUSTOMER-BOUNDARY-'.Str::upper(Str::random(8)),
                'name' => 'Customer account boundary test tenant',
                'status' => 'ACTIVE',
                'locale' => 'en',
                'timezone' => 'Africa/Addis_Ababa',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $users = [];
            foreach ([
                [$this->ownerId, 'Customer Boundary Owner'],
                [$this->managerId, 'Customer Account Manager'],
                [$this->approverId, 'Customer Account Approver'],
            ] as [$id, $name]) {
                $users[] = [
                    'id' => $id,
                    'name' => $name,
                    'email' => Str::lower(Str::slug($name)).'-'.Str::lower(Str::random(8)).'@example.test',
                    'password' => Hash::make('a-long-customer-boundary-password'),
                    'status' => 'ACTIVE',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            $admin->table('users')->insert($users);

            $memberships = [];
            foreach ([
                [$this->ownerId, 'OWNER'],
                [$this->managerId, 'MEMBER'],
                [$this->approverId, 'MEMBER'],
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

            foreach ([
                [$this->managerId, 'CUSTOMER_MASTER_DATA_MANAGER'],
                [$this->approverId, 'CUSTOMER_MASTER_DATA_APPROVER'],
            ] as [$userId, $roleCode]) {
                $admin->table('tenant_domain_role_assignments')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $this->tenantId,
                    'user_id' => $userId,
                    'role_code' => $roleCode,
                    'scope_type' => 'TENANT',
                    'scope_id' => null,
                    'status' => 'ACTIVE',
                    'valid_from' => now()->toDateString(),
                    'valid_to' => null,
                    'grant_reason' => 'Approved customer master governance role for regression verification.',
                    'granted_by' => $this->ownerId,
                    'approved_by' => $this->ownerId,
                    'approved_at' => $now,
                    'revoked_by' => null,
                    'revoked_at' => null,
                    'revocation_reason' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    private function actAs(string $userId): void
    {
        $user = User::query()->findOrFail($userId);
        Sanctum::actingAs($user, ['tenant:select', 'erp:access']);
        $this->withHeader('X-Tenant-Id', $this->tenantId);
    }

    public function test_customer_account_onboarding_requires_contact_and_registered_billing_address_before_activation(): void
    {
        $this->actAs($this->managerId);
        $created = $this->postJson('/api/v1/distribution/customer-accounts', [
            'customer_code' => 'CUS-ADDIS-001',
            'account_type' => 'BUSINESS',
            'legal_name' => 'Addis Wholesale Trading PLC',
            'display_name' => 'Addis Wholesale',
            'external_reference' => 'EXT-ADDIS-001',
            'tax_identifier' => 'ET-TIN-000001',
            'country_code' => 'ET',
            'default_currency' => 'ETB',
            'credit_limit' => '250000.00',
            'credit_currency' => 'ETB',
            'payment_terms_code' => 'NET-30',
            'delivery_terms_code' => 'DELIVERED-ADDIS',
        ])->assertCreated()->assertJsonPath('data.status', 'DRAFT');

        $customerId = $created->json('data.id');

        $this->postJson('/api/v1/distribution/customer-accounts/'.$customerId.'/activate', [
            'reason' => 'Activate after verifying the required customer onboarding records.',
        ])->assertForbidden();

        $this->postJson('/api/v1/distribution/customer-accounts/'.$customerId.'/contacts', [
            'contact_code' => 'PRIMARY',
            'contact_type' => 'GENERAL',
            'contact_name' => 'Customer Commercial Contact',
            'email' => 'orders@addis-wholesale.example',
            'preferred_language' => 'en',
            'is_primary' => true,
        ])->assertCreated();

        $this->postJson('/api/v1/distribution/customer-accounts/'.$customerId.'/addresses', [
            'address_code' => 'BILL-01',
            'address_type' => 'BILL_TO',
            'address_name' => 'Registered Billing Office',
            'address_line1' => 'Bole Road',
            'city' => 'Addis Ababa',
            'region' => 'Addis Ababa',
            'country_code' => 'ET',
            'is_default' => true,
        ])->assertCreated();

        $this->actAs($this->approverId);
        $this->postJson('/api/v1/distribution/customer-accounts/'.$customerId.'/activate', [
            'reason' => 'Primary customer contact and default billing address were reviewed.',
        ])->assertOk()->assertJsonPath('data.status', 'ACTIVE');

        $this->actAs($this->managerId);
        $this->getJson('/api/v1/distribution/customer-accounts/'.$customerId)
            ->assertOk()
            ->assertJsonPath('data.account.customer_code', 'CUS-ADDIS-001')
            ->assertJsonPath('data.contacts.0.contact_name', 'Customer Commercial Contact')
            ->assertJsonPath('data.addresses.0.address_code', 'BILL-01');

        $account = DB::connection('pgsql_test_admin')->table('customer_accounts')
            ->where('tenant_id', $this->tenantId)
            ->where('id', $customerId)
            ->first();

        self::assertSame('ACTIVE', $account->status);
        self::assertSame($this->approverId, $account->activated_by);
    }

    public function test_customer_details_cannot_be_created_for_a_suspended_account(): void
    {
        $now = now();
        $customerId = (string) Str::uuid();
        $admin = DB::connection('pgsql_test_admin');

        $admin->table('customer_accounts')->insert([
            'id' => $customerId,
            'tenant_id' => $this->tenantId,
            'customer_code' => 'CUS-SUSPENDED-001',
            'account_type' => 'BUSINESS',
            'legal_name' => 'Suspended Customer PLC',
            'display_name' => 'Suspended Customer',
            'country_code' => 'ET',
            'status' => 'SUSPENDED',
            'credit_status' => 'NOT_REVIEWED',
            'data_classification' => 'CONFIDENTIAL',
            'created_by' => $this->ownerId,
            'activated_by' => $this->ownerId,
            'activated_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->actAs($this->managerId);
        $this->postJson('/api/v1/distribution/customer-accounts/'.$customerId.'/contacts', [
            'contact_code' => 'PRIMARY',
            'contact_type' => 'GENERAL',
            'contact_name' => 'Suspended Customer Contact',
            'email' => 'contact@suspended.example',
            'is_primary' => true,
        ])->assertUnprocessable();

        self::assertSame(0, (int) $admin->table('customer_account_contacts')
            ->where('tenant_id', $this->tenantId)
            ->where('customer_account_id', $customerId)
            ->count());
    }
}
