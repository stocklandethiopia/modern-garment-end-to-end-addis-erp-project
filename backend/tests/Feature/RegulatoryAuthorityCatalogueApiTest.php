<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RegulatoryAuthorityCatalogueApiTest extends TestCase
{
    private string $tenantId;

    private string $ownerId;

    private string $approverId;

    private string $researcherId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantId = (string) Str::uuid();
        $this->ownerId = (string) Str::uuid();
        $this->approverId = (string) Str::uuid();
        $this->researcherId = (string) Str::uuid();

        $admin = DB::connection('pgsql_test_admin');
        $now = now();

        $admin->transaction(function () use ($admin, $now): void {
            $admin->table('tenants')->insert([
                'id' => $this->tenantId,
                'code' => 'CATALOGUE-'.Str::upper(Str::random(8)),
                'name' => 'Regulatory authority catalogue API tenant',
                'status' => 'ACTIVE',
                'locale' => 'en',
                'timezone' => 'Africa/Addis_Ababa',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $users = [];
            foreach ([
                [$this->ownerId, 'Catalogue Tenant Owner'],
                [$this->approverId, 'Catalogue Role Approver'],
                [$this->researcherId, 'Catalogue Regulatory Researcher'],
            ] as [$id, $name]) {
                $users[] = [
                    'id' => $id,
                    'name' => $name,
                    'email' => 'catalogue-'.Str::lower(Str::random(10)).'@example.test',
                    'password' => Hash::make('catalogue-api-test-password'),
                    'status' => 'ACTIVE',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            $admin->table('users')->insert($users);

            $memberships = [];
            foreach ([
                [$this->ownerId, 'OWNER'],
                [$this->approverId, 'ADMIN'],
                [$this->researcherId, 'MEMBER'],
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

            $admin->table('tenant_domain_role_assignments')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $this->tenantId,
                'user_id' => $this->researcherId,
                'role_code' => 'REGULATORY_RESEARCHER',
                'scope_type' => 'TENANT',
                'scope_id' => null,
                'status' => 'ACTIVE',
                'valid_from' => $now->toDateString(),
                'valid_to' => null,
                'grant_reason' => 'Grant the member regulatory researcher access for the catalogue API feature test.',
                'granted_by' => $this->approverId,
                'approved_by' => $this->ownerId,
                'approved_at' => $now,
                'revoked_by' => null,
                'revoked_at' => null,
                'revocation_reason' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }

    private function actAsTenantActor(string $userId): void
    {
        Sanctum::actingAs(User::query()->findOrFail($userId), ['tenant:select', 'erp:access']);
        $this->withHeader('X-Tenant-Id', $this->tenantId);
    }

    public function test_existing_wp02_migration_allows_every_regulatory_authorization_role(): void
    {
        $constraint = DB::connection('pgsql_test_admin')->selectOne(<<<'SQL'
SELECT pg_get_constraintdef(constraint_row.oid) AS definition
FROM pg_constraint AS constraint_row
JOIN pg_class AS relation ON relation.oid = constraint_row.conrelid
JOIN pg_namespace AS namespace ON namespace.oid = relation.relnamespace
WHERE namespace.nspname = 'public'
  AND relation.relname = 'tenant_domain_role_assignments'
  AND constraint_row.conname = 'tenant_domain_role_assignments_role_code_check'
SQL);

        self::assertNotNull($constraint, 'The tenant domain-role assignment CHECK constraint must exist.');
        $definition = (string) $constraint->definition;

        foreach ([
            'ETHIOPIA_COMPLIANCE_OWNER',
            'REGULATORY_RESEARCHER',
            'TAX_REVIEWER',
            'CUSTOMS_REVIEWER',
            'HR_COMPLIANCE',
            'STATUTORY_ACTIVATOR',
            'COMPLIANCE_AUDITOR',
        ] as $roleCode) {
            self::assertStringContainsString("'".$roleCode."'", $definition);
        }
    }

    public function test_owner_without_a_regulatory_domain_role_cannot_read_the_catalogue(): void
    {
        $this->actAsTenantActor($this->ownerId);

        $this->getJson('/api/v1/regulatory/authority-catalogue')
            ->assertForbidden();
    }

    public function test_regulatory_researcher_can_read_import_and_replay_selected_authorities_only_within_the_tenant(): void
    {
        $this->actAsTenantActor($this->researcherId);

        $this->getJson('/api/v1/regulatory/authority-catalogue')
            ->assertOk()
            ->assertJsonPath('data.catalogue_id', 'ET-AUTHORITY-DISCOVERY')
            ->assertJsonPath('data.catalogue_version', '1.0.0')
            ->assertJsonPath('data.authorities.0.tenant_import_status', 'NOT_IMPORTED');

        $payload = [
            'catalogue_version' => '1.0.0',
            'authority_codes' => ['ET-MOR'],
            'reason' => 'Import the selected source-pinned Ministry of Revenues directory entry into this tenant registry.',
        ];

        $first = $this->postJson('/api/v1/regulatory/authority-catalogue/import', $payload)
            ->assertOk()
            ->assertJsonPath('data.imported_count', 1)
            ->assertJsonPath('data.already_imported_count', 0)
            ->assertJsonPath('data.statutory_activation', false);
        $authorityId = $first->json('data.results.0.authority_id');
        self::assertIsString($authorityId);

        $this->postJson('/api/v1/regulatory/authority-catalogue/import', $payload)
            ->assertOk()
            ->assertJsonPath('data.imported_count', 0)
            ->assertJsonPath('data.already_imported_count', 1)
            ->assertJsonPath('data.results.0.status', 'ALREADY_IMPORTED');

        $this->getJson('/api/v1/regulatory/authority-catalogue')
            ->assertOk()
            ->assertJsonPath('data.authorities.1.tenant_import_status', 'IMPORTED')
            ->assertJsonPath('data.authorities.1.tenant_authority_id', $authorityId);

        $admin = DB::connection('pgsql_test_admin');
        self::assertSame(1, $admin->table('regulatory_authorities')
            ->where('tenant_id', $this->tenantId)
            ->where('authority_code', 'ET-MOR')
            ->count());
        self::assertSame(1, $admin->table('integration_outbox_events')
            ->where('tenant_id', $this->tenantId)
            ->where('event_key', 'ET-AUTHORITY-IMPORT:ET-AUTHORITY-DISCOVERY:1.0.0:ET-MOR')
            ->count());
        self::assertSame(1, $admin->table('audit_events')
            ->where('tenant_id', $this->tenantId)
            ->where('actor_user_id', $this->researcherId)
            ->where('action', 'REGULATORY_AUTHORITY_CATALOGUE_IMPORTED')
            ->where('object_id', $authorityId)
            ->count());
    }

    public function test_member_without_a_regulatory_researcher_role_cannot_import_authorities(): void
    {
        $otherMemberId = (string) Str::uuid();
        $now = now();
        $admin = DB::connection('pgsql_test_admin');
        $admin->table('users')->insert([
            'id' => $otherMemberId,
            'name' => 'Catalogue Member Without Role',
            'email' => 'catalogue-no-role-'.Str::lower(Str::random(10)).'@example.test',
            'password' => Hash::make('catalogue-api-test-password'),
            'status' => 'ACTIVE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $admin->table('tenant_memberships')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $this->tenantId,
            'user_id' => $otherMemberId,
            'membership_role' => 'MEMBER',
            'status' => 'ACTIVE',
            'joined_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->actAsTenantActor($otherMemberId);

        $this->postJson('/api/v1/regulatory/authority-catalogue/import', [
            'catalogue_version' => '1.0.0',
            'authority_codes' => ['ET-MOR'],
            'reason' => 'This member must not import authority entries without the proper domain role.',
        ])->assertForbidden();

        self::assertSame(0, $admin->table('regulatory_authorities')
            ->where('tenant_id', $this->tenantId)
            ->count());
    }
}
