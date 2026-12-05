<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('postgresql')]
class DomainRlsSecurityTest extends TestCase
{
    public function test_new_tenant_domain_tables_have_forced_rls(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL RLS verification requires PostgreSQL.');
        }

        $tables = [
            'supplier_accounts', 'sourcing_events', 'supplier_quotes', 'purchase_orders',
            'purchase_order_lines', 'goods_receipts', 'goods_receipt_lines', 'material_lots',
            'fabric_rolls', 'trim_lots', 'inventory_transactions', 'process_route_versions',
            'process_route_steps', 'production_orders', 'production_order_operations',
            'production_execution_events', 'cutting_bundles', 'bundle_operation_events',
            'quality_defect_catalog', 'quality_inspections', 'quality_nonconformances',
            'quality_corrective_actions', 'quality_release_decisions', 'customer_orders',
            'customer_order_lines', 'shipments', 'shipment_lines', 'operation_standard_versions',
            'work_centres', 'work_shift_definitions', 'capacity_calendar_slots',
            'production_plan_versions', 'production_plan_lines', 'workforce_skill_records',
            'workforce_assignments', 'incentive_policy_versions', 'incentive_calculation_drafts',
            'finance_periods', 'finance_accounts', 'finance_journals', 'finance_journal_lines',
            'statutory_rule_versions', 'regulatory_authorities', 'regulatory_instruments', 'regulatory_instrument_versions', 'regulatory_source_verifications', 'regulatory_clauses', 'regulatory_instrument_relationships', 'regulatory_applicability_profiles', 'regulatory_change_proposals', 'regulatory_proposal_impacts', 'regulatory_review_decisions', 'regulatory_rule_activation_events', 'regulatory_obligations', 'regulatory_obligation_occurrences', 'regulatory_transaction_rule_snapshots', 'payroll_run_drafts', 'payroll_run_lines',
            'document_assets', 'document_extraction_runs', 'integration_endpoint_registry',
            'integration_outbox_events', 'agent_run_audits', 'agent_action_proposals',
            'agent_approval_decisions', 'agent_action_events', 'device_scan_events',
            'receipt_line_material_lots', 'finished_goods_lots', 'finished_goods_transactions',
            'finished_goods_reservations', 'customer_accounts', 'customer_account_contacts',
            'customer_account_addresses', 'finance_journal_postings', 'finance_journal_reversals',
            'customer_credit_decisions', 'tenant_domain_role_assignments', 'platform_operator_grants',
            'platform_tenant_entitlements', 'platform_audit_events',
        ];

        foreach ($tables as $table) {
            $row = DB::selectOne(
                "SELECT c.relrowsecurity AS enabled, c.relforcerowsecurity AS forced
                   FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
                  WHERE n.nspname = 'public' AND c.relname = ?",
                [$table]
            );

            self::assertNotNull($row, "Expected tenant-owned table {$table} to exist.");
            self::assertTrue((bool) $row->enabled, "RLS is not enabled on {$table}.");
            self::assertTrue((bool) $row->forced, "RLS is not forced on {$table}.");
        }
    }

    public function test_runtime_role_cannot_mutate_append_only_inventory_or_finished_goods_ledgers(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL privilege verification requires PostgreSQL.');
        }

        $roles = DB::select("SELECT 1 FROM pg_roles WHERE rolname = 'app_runtime'");
        if ($roles === []) {
            $this->markTestSkipped('The app_runtime role is provisioned by the PostgreSQL CI environment.');
        }

        $checks = DB::select(
            "SELECT
                has_table_privilege('app_runtime', 'public.inventory_transactions', 'UPDATE') AS raw_update,
                has_table_privilege('app_runtime', 'public.inventory_transactions', 'DELETE') AS raw_delete,
                has_table_privilege('app_runtime', 'public.finished_goods_transactions', 'UPDATE') AS fg_update,
                has_table_privilege('app_runtime', 'public.finished_goods_transactions', 'DELETE') AS fg_delete"
        );

        self::assertFalse((bool) $checks[0]->raw_update);
        self::assertFalse((bool) $checks[0]->raw_delete);
        self::assertFalse((bool) $checks[0]->fg_update);
        self::assertFalse((bool) $checks[0]->fg_delete);
    }

    public function test_runtime_role_sees_no_tenant_rows_without_a_tenant_context(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL RLS verification requires PostgreSQL.');
        }

        $roles = DB::select("SELECT 1 FROM pg_roles WHERE rolname = 'app_runtime'");
        if ($roles === []) {
            $this->markTestSkipped('The app_runtime role is provisioned by the PostgreSQL CI environment.');
        }

        DB::transaction(function (): void {
            DB::statement('SET LOCAL ROLE app_runtime');
            DB::selectOne("SELECT set_config('app.current_tenant_id', '', true)");
            $raw = DB::selectOne('SELECT COUNT(*) AS total FROM public.inventory_transactions');
            $finished = DB::selectOne('SELECT COUNT(*) AS total FROM public.finished_goods_transactions');
            self::assertSame(0, (int) $raw->total);
            self::assertSame(0, (int) $finished->total);
        });
    }

    public function test_every_tenant_owned_table_has_forced_rls(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL RLS inventory verification requires PostgreSQL.');
        }

        $tables = DB::connection('pgsql_test_admin')->select(<<<'SQL'
SELECT c.relname, c.relrowsecurity, c.relforcerowsecurity
  FROM pg_class c
  JOIN pg_namespace n ON n.oid = c.relnamespace
 WHERE n.nspname = 'public'
   AND c.relkind IN ('r', 'p')
   AND EXISTS (
       SELECT 1
         FROM pg_attribute a
        WHERE a.attrelid = c.oid
          AND a.attname = 'tenant_id'
          AND a.attnum > 0
          AND NOT a.attisdropped
   )
 ORDER BY c.relname
SQL);

        self::assertNotEmpty($tables, 'The database must contain tenant-owned tables for the RLS inventory.');

        foreach ($tables as $table) {
            self::assertTrue((bool) $table->relrowsecurity, $table->relname.' must enable RLS.');
            self::assertTrue((bool) $table->relforcerowsecurity, $table->relname.' must force RLS.');
        }
    }

    public function test_every_tenant_owned_table_has_a_policy_bound_to_the_active_tenant_context(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL policy verification requires PostgreSQL.');
        }

        $tables = DB::connection('pgsql_test_admin')->select(<<<'SQL'
WITH tenant_relations AS (
    SELECT c.oid, c.relname
      FROM pg_class c
      JOIN pg_namespace n ON n.oid = c.relnamespace
     WHERE n.nspname = 'public'
       AND c.relkind IN ('r', 'p')
       AND c.relname <> 'platform_audit_events'
       AND EXISTS (
           SELECT 1
             FROM pg_attribute a
            WHERE a.attrelid = c.oid
              AND a.attname = 'tenant_id'
              AND a.attnum > 0
              AND NOT a.attisdropped
       )
),
tenant_policies AS (
    SELECT schemaname, tablename,
           bool_or(
               (COALESCE(qual, '') || ' ' || COALESCE(with_check, ''))
               ILIKE '%app.current_tenant_id%'
           ) AS has_tenant_context_predicate
      FROM pg_policies
     WHERE schemaname = 'public'
     GROUP BY schemaname, tablename
)
SELECT relations.relname, COALESCE(policies.has_tenant_context_predicate, false) AS protected
  FROM tenant_relations relations
  LEFT JOIN tenant_policies policies
    ON policies.schemaname = 'public'
   AND policies.tablename = relations.relname
 ORDER BY relations.relname
SQL);

        self::assertNotEmpty($tables, 'The database must expose tenant-owned relations.');

        $missing = array_values(array_map(
            static fn (object $table): string => $table->relname,
            array_filter($tables, static fn (object $table): bool => ! (bool) $table->protected),
        ));

        self::assertSame(
            [],
            $missing,
            'Every tenant-owned table must have a row policy that explicitly binds rows to app.current_tenant_id.',
        );
    }

    public function test_foreign_keys_between_tenant_owned_tables_include_tenant_id_on_both_sides(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL constraint verification requires PostgreSQL.');
        }

        $violations = DB::connection('pgsql_test_admin')->select(<<<'SQL'
WITH tenant_relations AS (
    SELECT c.oid, c.relname
      FROM pg_class c
      JOIN pg_namespace n ON n.oid = c.relnamespace
     WHERE n.nspname = 'public'
       AND c.relkind IN ('r', 'p')
       AND EXISTS (
           SELECT 1
             FROM pg_attribute a
            WHERE a.attrelid = c.oid
              AND a.attname = 'tenant_id'
              AND a.attnum > 0
              AND NOT a.attisdropped
       )
)
SELECT child.relname AS child_table,
       parent.relname AS parent_table,
       constraint_row.conname,
       pg_get_constraintdef(constraint_row.oid) AS definition
  FROM pg_constraint constraint_row
  JOIN tenant_relations child ON child.oid = constraint_row.conrelid
  JOIN tenant_relations parent ON parent.oid = constraint_row.confrelid
 WHERE constraint_row.contype = 'f'
   AND NOT EXISTS (
       SELECT 1
         FROM unnest(constraint_row.conkey) WITH ORDINALITY AS child_key(attnum, ordinal)
         JOIN pg_attribute child_attribute
           ON child_attribute.attrelid = child.oid
          AND child_attribute.attnum = child_key.attnum
         JOIN unnest(constraint_row.confkey) WITH ORDINALITY AS parent_key(attnum, ordinal)
           ON parent_key.ordinal = child_key.ordinal
         JOIN pg_attribute parent_attribute
           ON parent_attribute.attrelid = parent.oid
          AND parent_attribute.attnum = parent_key.attnum
        WHERE child_attribute.attname = 'tenant_id'
          AND parent_attribute.attname = 'tenant_id'
   )
 ORDER BY child.relname, constraint_row.conname
SQL);

        $details = array_map(
            static fn (object $row): string => $row->child_table.'.'.$row->conname
                .' → '.$row->parent_table.' ('.$row->definition.')',
            $violations,
        );

        self::assertSame(
            [],
            $details,
            'A foreign key between tenant-owned tables must bind the child and parent through tenant_id; otherwise a tenant-local row could reference another tenant\'s parent.',
        );
    }

    public function test_platform_audit_events_are_forced_rls_and_inaccessible_to_customer_runtime(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL platform privilege verification requires PostgreSQL.');
        }

        $roles = DB::connection('pgsql_test_admin')->select("SELECT 1 FROM pg_roles WHERE rolname = 'app_runtime'");
        if ($roles === []) {
            $this->markTestSkipped('The app_runtime role is provisioned by the PostgreSQL CI environment.');
        }

        $table = DB::connection('pgsql_test_admin')->selectOne(<<<'SQL'
SELECT c.relrowsecurity AS enabled,
       c.relforcerowsecurity AS forced,
       has_table_privilege('app_runtime', 'public.platform_audit_events', 'SELECT') AS runtime_select,
       has_table_privilege('app_runtime', 'public.platform_audit_events', 'INSERT') AS runtime_insert,
       has_table_privilege('app_runtime', 'public.platform_audit_events', 'UPDATE') AS runtime_update,
       has_table_privilege('app_runtime', 'public.platform_audit_events', 'DELETE') AS runtime_delete
  FROM pg_class c
  JOIN pg_namespace n ON n.oid = c.relnamespace
 WHERE n.nspname = 'public'
   AND c.relname = 'platform_audit_events'
SQL);

        self::assertNotNull($table, 'The platform audit table must exist.');
        self::assertTrue((bool) $table->enabled, 'Platform audit storage must enable RLS.');
        self::assertTrue((bool) $table->forced, 'Platform audit storage must force RLS.');
        self::assertFalse((bool) $table->runtime_select, 'Customer runtime must not read platform audit records.');
        self::assertFalse((bool) $table->runtime_insert, 'Customer runtime must not write platform audit records.');
        self::assertFalse((bool) $table->runtime_update, 'Customer runtime must not update platform audit records.');
        self::assertFalse((bool) $table->runtime_delete, 'Customer runtime must not delete platform audit records.');
    }

    public function test_runtime_cannot_read_any_tenant_owned_table_without_a_tenant_context(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL RLS verification requires PostgreSQL.');
        }

        $roles = DB::connection('pgsql_test_admin')->select("SELECT 1 FROM pg_roles WHERE rolname = 'app_runtime'");
        if ($roles === []) {
            $this->markTestSkipped('The app_runtime role is provisioned by the PostgreSQL CI environment.');
        }

        $tables = DB::connection('pgsql_test_admin')->select(<<<'SQL'
SELECT c.relname
  FROM pg_class c
  JOIN pg_namespace n ON n.oid = c.relnamespace
 WHERE n.nspname = 'public'
   AND c.relkind IN ('r', 'p')
   AND c.relname <> 'platform_audit_events'
   AND EXISTS (
       SELECT 1
         FROM pg_attribute a
        WHERE a.attrelid = c.oid
          AND a.attname = 'tenant_id'
          AND a.attnum > 0
          AND NOT a.attisdropped
   )
 ORDER BY c.relname
SQL);

        $runtime = DB::connection('pgsql');
        $runtime->transaction(function () use ($runtime, $tables): void {
            $runtime->statement('SET LOCAL ROLE app_runtime');
            $runtime->selectOne("SELECT set_config('app.current_tenant_id', '', true)");
            $runtime->selectOne("SELECT set_config('app.current_user_id', '', true)");

            foreach ($tables as $table) {
                $visibleRows = $runtime->table($table->relname)->count();
                self::assertSame(
                    0,
                    $visibleRows,
                    "app_runtime must see no rows in tenant-owned table {$table->relname} without an explicit tenant context.",
                );
            }
        });
    }

    public function test_agent_and_device_runtime_updates_are_limited_to_transition_columns(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL privilege verification requires PostgreSQL.');
        }

        $roles = DB::select("SELECT 1 FROM pg_roles WHERE rolname = 'app_runtime'");
        if ($roles === []) {
            $this->markTestSkipped('The app_runtime role is provisioned by the PostgreSQL CI environment.');
        }

        $privileges = DB::selectOne(<<<'SQL'
SELECT
    has_column_privilege('app_runtime', 'public.agent_run_audits', 'status', 'UPDATE') AS run_status,
    has_column_privilege('app_runtime', 'public.agent_run_audits', 'output_sha256', 'UPDATE') AS run_output_hash,
    has_column_privilege('app_runtime', 'public.agent_run_audits', 'token_usage', 'UPDATE') AS run_token_usage,
    has_column_privilege('app_runtime', 'public.agent_run_audits', 'tool_trace', 'UPDATE') AS run_tool_trace,
    has_column_privilege('app_runtime', 'public.agent_run_audits', 'completed_at', 'UPDATE') AS run_completed_at,
    has_column_privilege('app_runtime', 'public.agent_run_audits', 'input_sha256', 'UPDATE') AS run_input_hash,
    has_column_privilege('app_runtime', 'public.agent_run_audits', 'started_by', 'UPDATE') AS run_started_by,
    has_column_privilege('app_runtime', 'public.agent_action_proposals', 'status', 'UPDATE') AS proposal_status,
    has_column_privilege('app_runtime', 'public.agent_action_proposals', 'proposed_payload', 'UPDATE') AS proposal_payload,
    has_column_privilege('app_runtime', 'public.device_scan_events', 'resolution_status', 'UPDATE') AS scan_status,
    has_column_privilege('app_runtime', 'public.device_scan_events', 'resolution_reference_type', 'UPDATE') AS scan_reference_type,
    has_column_privilege('app_runtime', 'public.device_scan_events', 'resolution_reference_id', 'UPDATE') AS scan_reference_id,
    has_column_privilege('app_runtime', 'public.device_scan_events', 'raw_metadata', 'UPDATE') AS scan_raw_metadata,
    has_column_privilege('app_runtime', 'public.device_scan_events', 'event_key', 'UPDATE') AS scan_event_key,
    has_column_privilege('app_runtime', 'public.device_scan_events', 'scanned_value', 'UPDATE') AS scan_value,
    has_table_privilege('app_runtime', 'public.agent_approval_decisions', 'UPDATE') AS approval_updates,
    has_table_privilege('app_runtime', 'public.agent_action_events', 'UPDATE') AS action_event_updates,
    has_table_privilege('app_runtime', 'public.agent_approval_decisions', 'DELETE') AS approval_deletes,
    has_table_privilege('app_runtime', 'public.agent_action_events', 'DELETE') AS action_event_deletes
SQL);

        foreach ([
            'run_status', 'run_output_hash', 'run_token_usage', 'run_tool_trace',
            'run_completed_at', 'proposal_status', 'scan_status', 'scan_reference_type',
            'scan_reference_id', 'scan_raw_metadata',
        ] as $column) {
            self::assertTrue((bool) $privileges->{$column}, "app_runtime cannot update required transition column {$column}.");
        }

        foreach ([
            'run_input_hash', 'run_started_by', 'proposal_payload',
            'scan_event_key', 'scan_value', 'approval_updates', 'action_event_updates',
            'approval_deletes', 'action_event_deletes',
        ] as $column) {
            self::assertFalse((bool) $privileges->{$column}, "app_runtime has an unexpected update/delete privilege: {$column}.");
        }
    }

    public function test_regulatory_runtime_mutations_are_column_scoped(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL privilege verification requires PostgreSQL.');
        }

        $roles = DB::select("SELECT 1 FROM pg_roles WHERE rolname = 'app_runtime'");
        if ($roles === []) {
            $this->markTestSkipped('The app_runtime role is provisioned by the PostgreSQL CI environment.');
        }

        $privileges = DB::connection('pgsql')->selectOne(<<<'SQL'
SELECT
    has_table_privilege('app_runtime', 'public.regulatory_change_proposals', 'UPDATE') AS proposal_table_update,
    has_table_privilege('app_runtime', 'public.regulatory_change_proposals', 'DELETE') AS proposal_delete,
    has_column_privilege('app_runtime', 'public.regulatory_change_proposals', 'status', 'UPDATE') AS proposal_status_update,
    has_column_privilege('app_runtime', 'public.regulatory_change_proposals', 'title', 'UPDATE') AS proposal_title_update,
    has_table_privilege('app_runtime', 'public.statutory_rule_versions', 'UPDATE') AS statutory_table_update,
    has_column_privilege('app_runtime', 'public.statutory_rule_versions', 'activation_status', 'UPDATE') AS statutory_activation_update,
    has_column_privilege('app_runtime', 'public.statutory_rule_versions', 'source_title', 'UPDATE') AS statutory_source_title_update
SQL);

        self::assertFalse((bool) $privileges->proposal_table_update, 'Proposal content must not have table-wide UPDATE permission.');
        self::assertFalse((bool) $privileges->proposal_delete, 'Proposal records must not be deleted by the runtime role.');
        self::assertTrue((bool) $privileges->proposal_status_update, 'The runtime role must be able to perform approved proposal state transitions.');
        self::assertFalse((bool) $privileges->proposal_title_update, 'Submitted proposal content must remain immutable.');
        self::assertFalse((bool) $privileges->statutory_table_update, 'Statutory source and rule content must not have table-wide UPDATE permission.');
        self::assertTrue((bool) $privileges->statutory_activation_update, 'The activation workflow must be able to request an audited activation transition.');
        self::assertFalse((bool) $privileges->statutory_source_title_update, 'Statutory source provenance must not be editable by runtime users.');
    }

    public function test_statutory_rule_cannot_be_inserted_already_approved_or_active(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('The statutory activation guard requires PostgreSQL.');
        }

        $runtime = DB::connection('pgsql');
        $tenantId = (string) Str::uuid();
        $userId = (string) Str::uuid();

        foreach ([
            ['verification_status' => 'UNVERIFIED', 'activation_status' => 'ACTIVE'],
            ['verification_status' => 'PROFESSIONAL_APPROVED', 'activation_status' => 'INACTIVE'],
        ] as $state) {
            try {
                $runtime->transaction(function () use ($runtime, $tenantId, $userId, $state): void {
                    $runtime->statement('SET LOCAL ROLE app_runtime');
                    $runtime->selectOne("SELECT set_config('app.current_tenant_id', ?, true)", [$tenantId]);
                    $runtime->table('statutory_rule_versions')->insert([
                        'id' => (string) Str::uuid(),
                        'tenant_id' => $tenantId,
                        'jurisdiction_code' => 'ET',
                        'rule_domain' => 'OTHER',
                        'rule_code' => 'TEST-UNAPPROVED-'.strtoupper(Str::random(6)),
                        'source_authority' => 'Test Authority',
                        'source_title' => 'Test source title',
                        'source_reference' => 'TEST-SOURCE-REFERENCE',
                        'source_sha256' => str_repeat('a', 64),
                        'source_document_reference' => (string) Str::uuid(),
                        'effective_from' => '2026-01-01',
                        'rule_payload' => json_encode(['test' => true], JSON_THROW_ON_ERROR),
                        'verification_status' => $state['verification_status'],
                        'verified_by' => null,
                        'verified_at' => null,
                        'professional_approval_reference' => null,
                        'created_by' => $userId,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'activation_status' => $state['activation_status'],
                        'activation_sha256' => null,
                    ]);
                });
                self::fail('The database accepted a statutory rule inserted outside the approved source/review/activation workflow.');
            } catch (QueryException $exception) {
                self::assertStringContainsString(
                    'statutory rule must be inserted unverified and inactive',
                    strtolower($exception->getMessage()),
                );
            }
        }
    }

    public function test_regulatory_governance_tables_have_forced_tenant_rls(): void
    {
        $tables = [
            'regulatory_authorities',
            'regulatory_instruments',
            'regulatory_instrument_versions',
            'regulatory_source_verifications',
            'regulatory_clauses',
            'regulatory_instrument_relationships',
            'regulatory_applicability_profiles',
            'regulatory_change_proposals',
            'regulatory_proposal_impacts',
            'regulatory_review_decisions',
            'regulatory_rule_activation_events',
            'regulatory_obligations',
            'regulatory_obligation_occurrences',
            'regulatory_transaction_rule_snapshots',
        ];

        $rows = DB::connection('pgsql')->table('pg_class as c')
            ->join('pg_namespace as n', 'n.oid', '=', 'c.relnamespace')
            ->where('n.nspname', 'public')
            ->whereIn('c.relname', $tables)
            ->selectRaw(
                "c.relname, c.relrowsecurity, c.relforcerowsecurity, EXISTS (SELECT 1 FROM pg_policy p WHERE p.polrelid = c.oid AND p.polname = 'tenant_isolation') AS has_tenant_policy"
            )
            ->get()
            ->keyBy('relname');

        $this->assertCount(count($tables), $rows, 'Every regulatory governance table must exist.');
        foreach ($tables as $table) {
            $row = $rows->get($table);
            $this->assertNotNull($row, "Missing regulatory table {$table}.");
            $this->assertTrue((bool) $row->relrowsecurity, "{$table} must enable RLS.");
            $this->assertTrue((bool) $row->relforcerowsecurity, "{$table} must force RLS.");
            $this->assertTrue((bool) $row->has_tenant_policy, "{$table} must have tenant isolation policy.");
        }
    }
}
