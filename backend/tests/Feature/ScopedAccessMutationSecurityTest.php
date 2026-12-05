<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Authorization\DomainCapabilityAuthorizer;
use App\Services\ScopedAccessService;
use App\Services\TenantProvisioningService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ScopedAccessMutationSecurityTest extends TestCase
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
                'code' => 'SCOPE-'.Str::upper(Str::random(8)),
                'name' => 'Scope mutation security tenant',
                'status' => 'ACTIVE',
                'locale' => 'en',
                'timezone' => 'Africa/Addis_Ababa',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $users = [];
            foreach ([
                [$this->ownerId, 'Scope Owner'],
                [$this->adminId, 'Scope Administrator'],
                [$this->memberId, 'Scope Member'],
            ] as [$id, $name]) {
                $users[] = [
                    'id' => $id,
                    'name' => $name,
                    'email' => Str::lower(Str::slug($name)).'-'.Str::lower(Str::random(8)).'@example.test',
                    'password' => Hash::make('a-long-scope-test-password'),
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
        $user = User::query()->findOrFail($userId);
        Sanctum::actingAs($user, ['tenant:select', 'erp:access']);
        $this->withHeader('X-Tenant-Id', $this->tenantId);
    }

    public function test_runtime_has_read_only_table_access_and_narrow_scope_mutation_functions(): void
    {
        $runtime = DB::connection('pgsql');

        foreach (['INSERT', 'UPDATE', 'DELETE'] as $privilege) {
            $this->assertFalse(
                (bool) $runtime->scalar(
                    "SELECT has_table_privilege('app_runtime', 'public.tenant_access_scope_modes', ?)",
                    [$privilege],
                ),
                "app_runtime must not have {$privilege} privilege on tenant_access_scope_modes.",
            );
            $this->assertFalse(
                (bool) $runtime->scalar(
                    "SELECT has_table_privilege('app_runtime', 'public.tenant_access_scopes', ?)",
                    [$privilege],
                ),
                "app_runtime must not have {$privilege} privilege on tenant_access_scopes.",
            );
        }

        $this->assertTrue((bool) $runtime->scalar(
            "SELECT has_table_privilege('app_runtime', 'public.tenant_access_scope_modes', 'SELECT')",
        ));
        $this->assertTrue((bool) $runtime->scalar(
            "SELECT has_table_privilege('app_runtime', 'public.tenant_access_scopes', 'SELECT')",
        ));

        $control = DB::connection('pgsql_control');
        $this->assertSame('app_control', (string) $control->scalar('SELECT current_user'));
        $this->assertFalse((bool) $control->scalar("SELECT has_schema_privilege('app_control', 'public', 'CREATE')"));
        $this->assertFalse((bool) $control->scalar("SELECT rolsuper OR rolcreaterole OR rolbypassrls FROM pg_roles WHERE rolname = 'app_control'"));
        foreach ([
            'public.set_tenant_member_scope_mode(uuid,text,text)',
            'public.grant_tenant_access_scope(uuid,text,uuid,text,text,date,date,text)',
            'public.revoke_tenant_access_scope(uuid,text)',
        ] as $function) {
            $this->assertFalse(
                (bool) $runtime->scalar(
                    "SELECT has_function_privilege('app_runtime', ?, 'EXECUTE')",
                    [$function],
                ),
                "app_runtime must not execute privileged scope API {$function}.",
            );
            $this->assertTrue(
                (bool) $control->scalar(
                    "SELECT has_function_privilege('app_control', ?, 'EXECUTE')",
                    [$function],
                ),
                "app_control must execute the intended scope API {$function}.",
            );
        }

        foreach (['SELECT', 'INSERT', 'UPDATE', 'DELETE'] as $privilege) {
            $this->assertFalse((bool) $control->scalar(
                "SELECT has_table_privilege('app_control', 'public.tenant_access_scope_modes', ?)",
                [$privilege],
            ));
            $this->assertFalse((bool) $control->scalar(
                "SELECT has_table_privilege('app_control', 'public.tenant_access_scopes', ?)",
                [$privilege],
            ));
        }
    }

    public function test_tenant_owner_can_change_member_scope_mode_and_the_database_writes_audit_atomically(): void
    {
        $this->actAs($this->ownerId);

        $this->putJson('/api/v1/enterprise/members/'.$this->memberId.'/access-scope-mode', [
            'scope_mode' => 'SCOPED',
            'reason' => 'Restrict this member to approved operating scopes.',
        ])->assertOk()
            ->assertJsonPath('data.user_id', $this->memberId)
            ->assertJsonPath('data.scope_mode', 'SCOPED');

        $this->assertDatabaseHas('tenant_access_scope_modes', [
            'tenant_id' => $this->tenantId,
            'user_id' => $this->memberId,
            'scope_mode' => 'SCOPED',
            'changed_by' => $this->ownerId,
        ], 'pgsql_test_admin');

        $this->assertDatabaseHas('audit_events', [
            'tenant_id' => $this->tenantId,
            'actor_user_id' => $this->ownerId,
            'action' => 'TENANT_MEMBER_SCOPE_MODE_CHANGED',
            'object_id' => $this->memberId,
            'reason' => 'Restrict this member to approved operating scopes.',
        ], 'pgsql_test_admin');
    }

    public function test_tenant_administrator_can_grant_and_revoke_a_market_scope_with_audit_events(): void
    {
        $this->actAs($this->adminId);

        $grant = $this->postJson('/api/v1/enterprise/members/'.$this->memberId.'/access-scopes', [
            'scope_type' => 'MARKET',
            'scope_code' => 'addis-ababa',
            'permission_code' => 'READ',
            'valid_from' => now()->toDateString(),
            'grant_reason' => 'Limit this member to Addis market reporting.',
        ])->assertCreated()
            ->assertJsonPath('data.user_id', $this->memberId)
            ->assertJsonPath('data.scope_type', 'MARKET')
            ->assertJsonPath('data.scope_code', 'ADDIS-ABABA')
            ->assertJsonPath('data.status', 'ACTIVE');

        $grantId = $grant->json('data.id');
        $this->assertIsString($grantId);

        $this->assertDatabaseHas('audit_events', [
            'tenant_id' => $this->tenantId,
            'actor_user_id' => $this->adminId,
            'action' => 'TENANT_ACCESS_SCOPE_GRANTED',
            'object_id' => $grantId,
            'reason' => 'Limit this member to Addis market reporting.',
        ], 'pgsql_test_admin');

        $this->postJson('/api/v1/enterprise/members/'.$this->memberId.'/access-scopes', [
            'scope_type' => 'MARKET',
            'scope_code' => 'ADDIS-ABABA',
            'permission_code' => 'READ',
            'valid_from' => now()->toDateString(),
            'grant_reason' => 'Attempt to duplicate the active Addis market scope.',
        ])->assertUnprocessable();

        $this->postJson('/api/v1/enterprise/members/'.$this->memberId.'/access-scopes/'.$grantId.'/revoke', [
            'reason' => 'Remove the member market access after reassignment.',
        ])->assertOk()
            ->assertJsonPath('data.id', $grantId)
            ->assertJsonPath('data.status', 'REVOKED')
            ->assertJsonPath('data.revoked_by', $this->adminId);

        $this->assertDatabaseHas('tenant_access_scopes', [
            'tenant_id' => $this->tenantId,
            'id' => $grantId,
            'status' => 'REVOKED',
            'revoked_by' => $this->adminId,
        ], 'pgsql_test_admin');

        $this->assertDatabaseHas('audit_events', [
            'tenant_id' => $this->tenantId,
            'actor_user_id' => $this->adminId,
            'action' => 'TENANT_ACCESS_SCOPE_REVOKED',
            'object_id' => $grantId,
            'reason' => 'Remove the member market access after reassignment.',
        ], 'pgsql_test_admin');
    }

    public function test_tenant_administrator_cannot_scope_or_grant_access_to_the_tenant_owner(): void
    {
        $this->actAs($this->adminId);

        $this->putJson('/api/v1/enterprise/members/'.$this->ownerId.'/access-scope-mode', [
            'scope_mode' => 'SCOPED',
            'reason' => 'An administrator cannot restrict the tenant owner identity.',
        ])->assertForbidden();

        $this->postJson('/api/v1/enterprise/members/'.$this->ownerId.'/access-scopes', [
            'scope_type' => 'MARKET',
            'scope_code' => 'ADDIS-ABABA',
            'permission_code' => 'READ',
            'grant_reason' => 'An administrator cannot grant scoped access to the tenant owner.',
        ])->assertForbidden();

        $this->assertDatabaseMissing('tenant_access_scope_modes', [
            'tenant_id' => $this->tenantId,
            'user_id' => $this->ownerId,
        ], 'pgsql_test_admin');

        $this->assertDatabaseMissing('tenant_access_scopes', [
            'tenant_id' => $this->tenantId,
            'user_id' => $this->ownerId,
        ], 'pgsql_test_admin');
    }

    public function test_scoped_access_routes_reject_malformed_member_and_grant_ids(): void
    {
        $this->actAs($this->ownerId);

        $this->getJson('/api/v1/enterprise/members/not-a-uuid/access-scopes')
            ->assertNotFound();

        $this->putJson('/api/v1/enterprise/members/not-a-uuid/access-scope-mode', [
            'scope_mode' => 'SCOPED',
            'reason' => 'Validate malformed route identity before database mutation.',
        ])->assertNotFound();

        $this->postJson('/api/v1/enterprise/members/not-a-uuid/access-scopes', [
            'scope_type' => 'MARKET',
            'scope_code' => 'ADDIS',
            'permission_code' => 'READ',
            'grant_reason' => 'Validate malformed route identity before database mutation.',
        ])->assertNotFound();

        $validUserId = $this->memberId;
        $this->postJson('/api/v1/enterprise/members/'.$validUserId.'/access-scopes/not-a-uuid/revoke', [
            'reason' => 'Validate malformed scope grant identifier before database mutation.',
        ])->assertNotFound();
    }

    public function test_scope_security_migration_cannot_be_rolled_back_to_restore_direct_runtime_writes(): void
    {
        $migration = require database_path('migrations/2026_11_29_000035_secure_tenant_access_scope_mutations.php');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Security migration 000035 is forward-only');

        $migration->down();
    }

    public function test_runtime_cannot_spoof_an_admin_guc_and_execute_the_scope_mutation_function(): void
    {
        $runtime = DB::connection('pgsql');
        $runtime->beginTransaction();

        try {
            $runtime->select(
                "SELECT set_config('app.current_tenant_id', ?, true)",
                [$this->tenantId],
            );
            $runtime->select(
                "SELECT set_config('app.current_user_id', ?, true)",
                [$this->ownerId],
            );

            try {
                $runtime->select(
                    'SELECT * FROM public.set_tenant_member_scope_mode(?::uuid, ?, ?)',
                    [
                        $this->adminId,
                        'TENANT_WIDE',
                        'Attempt to bypass the tenant administrator scope control.',
                    ],
                );
                $this->fail('The ordinary app_runtime role must not invoke the privileged mutation API, even with a forged administrator GUC.');
            } catch (QueryException $exception) {
                $this->assertSame('42501', $exception->errorInfo[0] ?? null);
            }
        } finally {
            if ($runtime->transactionLevel() > 0) {
                $runtime->rollBack();
            }
        }

        $this->assertDatabaseMissing('tenant_access_scope_modes', [
            'tenant_id' => $this->tenantId,
            'user_id' => $this->adminId,
        ], 'pgsql_test_admin');
    }

    public function test_entity_department_warehouse_and_channel_scope_targets_are_tenant_owned_and_enforced(): void
    {
        $admin = DB::connection('pgsql_test_admin');
        $now = now();
        $entityId = (string) Str::uuid();
        $siteId = (string) Str::uuid();
        $nodeId = (string) Str::uuid();
        $warehouseId = (string) Str::uuid();
        $departmentId = (string) Str::uuid();

        $admin->table('legal_entities')->insert([
            'id' => $entityId, 'tenant_id' => $this->tenantId,
            'registration_number' => 'REG-'.Str::upper(Str::random(8)),
            'legal_name' => 'Scope Test Manufacturing PLC', 'legal_form' => 'PLC',
            'country_code' => 'ET', 'base_currency' => 'ETB', 'status' => 'ACTIVE',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $admin->table('business_sites')->insert([
            'id' => $siteId, 'tenant_id' => $this->tenantId, 'legal_entity_id' => $entityId,
            'code' => 'SITE-'.Str::upper(Str::random(5)), 'site_type' => 'FACTORY',
            'name' => 'Scope Test Factory', 'country_code' => 'ET',
            'timezone' => 'Africa/Addis_Ababa', 'status' => 'ACTIVE',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $admin->table('operational_nodes')->insert([
            'id' => $nodeId, 'tenant_id' => $this->tenantId,
            'business_site_id' => $siteId, 'legal_entity_id' => $entityId,
            'code' => 'NODE-'.Str::upper(Str::random(5)), 'node_type' => 'WAREHOUSE',
            'name' => 'Scope Test Warehouse Node', 'capabilities' => json_encode(['STOCK_HOLDING' => true]),
            'stock_holding_enabled' => true, 'status' => 'ACTIVE',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $admin->table('inventory_locations')->insert([
            'id' => $warehouseId, 'tenant_id' => $this->tenantId,
            'operational_node_id' => $nodeId, 'parent_id' => null,
            'code' => 'WH-'.Str::upper(Str::random(5)), 'location_type' => 'WAREHOUSE',
            'allow_stock' => true, 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $admin->table('org_units')->insert([
            'id' => $departmentId, 'tenant_id' => $this->tenantId, 'parent_id' => null,
            'legal_entity_id' => $entityId, 'business_site_id' => $siteId,
            'unit_code' => 'CUTTING-'.Str::upper(Str::random(4)), 'unit_name' => 'Cutting Department',
            'unit_type' => 'DEPARTMENT', 'status' => 'ACTIVE',
            'valid_from' => now()->toDateString(), 'valid_to' => null,
            'created_by' => $this->ownerId, 'updated_by' => null,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->actAs($this->adminId);
        $this->putJson('/api/v1/enterprise/members/'.$this->memberId.'/access-scope-mode', [
            'scope_mode' => 'SCOPED',
            'reason' => 'Restrict this member to explicit tenant-owned enterprise dimensions.',
        ])->assertOk();

        $grants = [
            ['scope_type' => 'ENTITY', 'scope_id' => $entityId, 'permission_code' => 'READ', 'grant_reason' => 'Legal entity access for finance.'],
            ['scope_type' => 'DEPARTMENT', 'scope_id' => $departmentId, 'permission_code' => 'READ', 'grant_reason' => 'Department access for manufacturing.'],
            ['scope_type' => 'WAREHOUSE', 'scope_id' => $warehouseId, 'permission_code' => 'READ', 'grant_reason' => 'Stock location access for logistics.'],
            ['scope_type' => 'CHANNEL', 'scope_code' => 'WHOLESALE', 'permission_code' => 'READ', 'grant_reason' => 'Wholesale channel access for commerce.'],
        ];

        foreach ($grants as $grant) {
            $this->postJson('/api/v1/enterprise/members/'.$this->memberId.'/access-scopes', $grant)
                ->assertCreated()
                ->assertJsonPath('data.scope_type', $grant['scope_type']);
        }

        $this->actAs($this->memberId);
        $runtime = DB::connection('pgsql');
        $runtime->beginTransaction();
        try {
            $runtime->select("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);
            $runtime->select("SELECT set_config('app.current_user_id', ?, true)", [$this->memberId]);
            $scopes = app(ScopedAccessService::class);
            $scopes->assertEntity($this->tenantId, $this->memberId, $entityId, 'READ');
            $scopes->assertDepartment($this->tenantId, $this->memberId, $departmentId, 'READ');
            $scopes->assertWarehouse($this->tenantId, $this->memberId, $warehouseId, 'READ');
            $scopes->assertChannel($this->tenantId, $this->memberId, 'WHOLESALE', 'READ');
        } finally {
            if ($runtime->transactionLevel() > 0) {
                $runtime->rollBack();
            }
        }

        $otherTenant = app(TenantProvisioningService::class)->provision(
            tenantCode: 'OTHER-'.Str::upper(Str::random(6)),
            tenantName: 'Other scope tenant',
            ownerEmail: 'other-scope-owner-'.Str::lower(Str::random(8)).'@example.test',
            ownerName: 'Other Scope Owner',
            ownerPassword: 'other-scope-owner-password-2026',
        );
        $otherTenantId = $otherTenant['tenant_id'];
        $otherEntityId = (string) Str::uuid();
        $admin->table('legal_entities')->insert([
            'id' => $otherEntityId, 'tenant_id' => $otherTenantId,
            'registration_number' => 'OTHER-'.Str::upper(Str::random(6)),
            'legal_name' => 'Other Tenant PLC', 'country_code' => 'ET',
            'base_currency' => 'ETB', 'status' => 'ACTIVE',
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->actAs($this->adminId);
        $this->postJson('/api/v1/enterprise/members/'.$this->memberId.'/access-scopes', [
            'scope_type' => 'ENTITY', 'scope_id' => $otherEntityId,
            'permission_code' => 'READ', 'grant_reason' => 'Attempt cross tenant entity scope.',
        ])->assertUnprocessable();
        $this->postJson('/api/v1/enterprise/members/'.$this->memberId.'/access-scopes', [
            'scope_type' => 'CHANNEL', 'scope_code' => 'UNSUPPORTED',
            'permission_code' => 'READ', 'grant_reason' => 'Attempt unsupported channel scope.',
        ])->assertUnprocessable();
    }

    public function test_scoped_members_can_pass_only_resource_guarded_ie_and_workforce_role_gates(): void
    {
        $this->actAs($this->ownerId);
        $this->putJson('/api/v1/enterprise/members/'.$this->memberId.'/access-scope-mode', [
            'scope_mode' => 'SCOPED',
            'reason' => 'Use only explicitly granted IE and workforce resources.',
        ])->assertOk();

        $admin = DB::connection('pgsql_test_admin');
        $now = now();
        foreach (['IE_MANAGER', 'PRODUCTION_PLANNER', 'PRODUCTION_SUPERVISOR', 'PRODUCTION_MANAGER'] as $roleCode) {
            $admin->table('tenant_domain_role_assignments')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $this->tenantId,
                'user_id' => $this->memberId,
                'role_code' => $roleCode,
                'scope_type' => 'TENANT',
                'scope_id' => null,
                'status' => 'ACTIVE',
                'valid_from' => now()->toDateString(),
                'valid_to' => null,
                'grant_reason' => 'Approved role for resource-scoped IE and workforce execution.',
                'granted_by' => $this->ownerId,
                'approved_by' => $this->adminId,
                'approved_at' => $now,
                'revoked_by' => null,
                'revoked_at' => null,
                'revocation_reason' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $member = User::query()->findOrFail($this->memberId);
        $runtime = DB::connection('pgsql');
        $runtime->beginTransaction();

        try {
            $runtime->select("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);
            $runtime->select("SELECT set_config('app.current_user_id', ?, true)", [$this->memberId]);

            $authorizer = app(DomainCapabilityAuthorizer::class);
            self::assertTrue($authorizer->allows($member, 'planning.manage-capacity'));
            self::assertTrue($authorizer->allows($member, 'planning.manage-ie-standard'));
            self::assertTrue($authorizer->allows($member, 'planning.approve-ie-standard'));
            self::assertTrue($authorizer->allows($member, 'planning.schedule-production-line'));
            self::assertTrue($authorizer->allows($member, 'planning.approve-production-plan'));
            self::assertTrue($authorizer->allows($member, 'workforce.assign-operations'));
            self::assertTrue($authorizer->allows($member, 'workforce.confirm-assignments'));

            self::assertFalse($authorizer->allows($member, 'planning.create-production-plan'));
            self::assertFalse($authorizer->allows($member, 'workforce.assess-skills'));
            self::assertFalse($authorizer->allows($member, 'sourcing.manage'));
        } finally {
            if ($runtime->transactionLevel() > 0) {
                $runtime->rollBack();
            }
        }
    }

    public function test_scoped_wholesale_member_can_create_orders_only_for_the_granted_customer_entity_and_channel(): void
    {
        $now = now();
        $entityId = (string) Str::uuid();
        $customerId = (string) Str::uuid();
        $admin = DB::connection('pgsql_test_admin');

        $admin->transaction(function () use ($admin, $now, $entityId, $customerId): void {
            $admin->table('legal_entities')->insert([
                'id' => $entityId,
                'tenant_id' => $this->tenantId,
                'registration_number' => 'SCOPE-ORDER-'.Str::upper(Str::random(8)),
                'legal_name' => 'Scoped Order Manufacturing PLC',
                'legal_form' => 'PLC',
                'country_code' => 'ET',
                'base_currency' => 'ETB',
                'status' => 'ACTIVE',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $admin->table('customer_accounts')->insert([
                'id' => $customerId,
                'tenant_id' => $this->tenantId,
                'customer_code' => 'SCOPE-CUSTOMER-'.Str::upper(Str::random(8)),
                'account_type' => 'BUSINESS',
                'legal_name' => 'Scoped Wholesale Customer PLC',
                'display_name' => 'Scoped Wholesale Customer',
                'country_code' => 'ET',
                'default_currency' => 'ETB',
                'status' => 'ACTIVE',
                'credit_status' => 'NOT_REVIEWED',
                'data_classification' => 'CONFIDENTIAL',
                'created_by' => $this->ownerId,
                'activated_by' => $this->ownerId,
                'activated_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $admin->table('tenant_domain_role_assignments')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $this->tenantId,
                'user_id' => $this->memberId,
                'role_code' => 'WHOLESALE_MANAGER',
                'scope_type' => 'TENANT',
                'scope_id' => null,
                'status' => 'ACTIVE',
                'valid_from' => now()->toDateString(),
                'valid_to' => null,
                'grant_reason' => 'Approved wholesale order role with explicit customer and entity scopes.',
                'granted_by' => $this->ownerId,
                'approved_by' => $this->adminId,
                'approved_at' => $now,
                'revoked_by' => null,
                'revoked_at' => null,
                'revocation_reason' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        $this->actAs($this->ownerId);
        $this->putJson('/api/v1/enterprise/members/'.$this->memberId.'/access-scope-mode', [
            'scope_mode' => 'SCOPED',
            'reason' => 'Restrict wholesale orders to one approved customer and legal entity.',
        ])->assertOk();

        foreach ([
            ['scope_type' => 'ENTITY', 'scope_id' => $entityId, 'permission_code' => 'CREATE', 'grant_reason' => 'Order creation for this tenant legal entity.'],
            ['scope_type' => 'CUSTOMER', 'scope_id' => $customerId, 'permission_code' => 'CREATE', 'grant_reason' => 'Order creation for this approved wholesale customer.'],
            ['scope_type' => 'CHANNEL', 'scope_code' => 'WHOLESALE', 'permission_code' => 'CREATE', 'grant_reason' => 'Order creation is limited to wholesale channel.'],
        ] as $grant) {
            $this->postJson('/api/v1/enterprise/members/'.$this->memberId.'/access-scopes', $grant)
                ->assertCreated();
        }

        $otherCustomerId = (string) Str::uuid();
        $otherTenant = app(TenantProvisioningService::class)->provision(
            tenantCode: 'FOREIGN-CUSTOMER-'.Str::upper(Str::random(6)),
            tenantName: 'Foreign customer tenant',
            ownerEmail: 'foreign-customer-owner-'.Str::lower(Str::random(8)).'@example.test',
            ownerName: 'Foreign Customer Tenant Owner',
            ownerPassword: 'foreign-customer-owner-password-2026',
        );
        $otherTenantId = $otherTenant['tenant_id'];
        $admin->table('customer_accounts')->insert([
            'id' => $otherCustomerId,
            'tenant_id' => $otherTenantId,
            'customer_code' => 'FOREIGN-CUSTOMER-ACCOUNT',
            'account_type' => 'BUSINESS',
            'legal_name' => 'Foreign Customer PLC',
            'display_name' => 'Foreign Customer',
            'country_code' => 'ET',
            'status' => 'ACTIVE',
            'credit_status' => 'NOT_REVIEWED',
            'data_classification' => 'CONFIDENTIAL',
            'created_by' => $this->ownerId,
            'activated_by' => $this->ownerId,
            'activated_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->postJson('/api/v1/enterprise/members/'.$this->memberId.'/access-scopes', [
            'scope_type' => 'CUSTOMER',
            'scope_id' => $otherCustomerId,
            'permission_code' => 'CREATE',
            'grant_reason' => 'Attempt to grant access to another tenant customer.',
        ])->assertUnprocessable();

        $this->actAs($this->memberId);
        $response = $this->postJson('/api/v1/distribution/customer-orders', [
            'legal_entity_id' => $entityId,
            'customer_account_id' => $customerId,
            'order_number' => 'SCOPE-SO-'.Str::upper(Str::random(8)),
            'channel_code' => 'WHOLESALE',
            'currency' => 'ETB',
            'lines' => [[
                'sku_code' => 'SCOPED-TSHIRT-001',
                'description' => 'Tenant and customer-scoped wholesale order line',
                'ordered_quantity' => '10.0000',
                'unit_price' => '250.000000',
            ]],
        ])->assertCreated();

        $orderId = $response->json('data.id');
        $stored = $admin->table('customer_orders')
            ->where('tenant_id', $this->tenantId)
            ->where('id', $orderId)
            ->first();

        self::assertNotNull($stored);
        self::assertSame($customerId, $stored->customer_account_id);
        self::assertSame($entityId, $stored->legal_entity_id);
        self::assertSame('WHOLESALE', $stored->channel_code);
        self::assertSame('Scoped Wholesale Customer', $stored->customer_name_snapshot);
    }
}
