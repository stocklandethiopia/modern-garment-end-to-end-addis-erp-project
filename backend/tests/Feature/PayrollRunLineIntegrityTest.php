<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PayrollRunLineIntegrityTest extends TestCase
{
    public function test_runtime_role_cannot_update_or_delete_calculated_payroll_lines(): void
    {
        $runtime = DB::connection('pgsql');

        $this->assertTrue((bool) $runtime->scalar(
            'SELECT has_table_privilege(?, ?, ?)',
            ['app_runtime', 'payroll_run_lines', 'SELECT'],
        ));
        $this->assertTrue((bool) $runtime->scalar(
            'SELECT has_table_privilege(?, ?, ?)',
            ['app_runtime', 'payroll_run_lines', 'INSERT'],
        ));
        $this->assertFalse((bool) $runtime->scalar(
            'SELECT has_table_privilege(?, ?, ?)',
            ['app_runtime', 'payroll_run_lines', 'UPDATE'],
        ));
        $this->assertFalse((bool) $runtime->scalar(
            'SELECT has_table_privilege(?, ?, ?)',
            ['app_runtime', 'payroll_run_lines', 'DELETE'],
        ));
    }

    public function test_payroll_line_insert_and_immutability_triggers_are_installed(): void
    {
        $runtime = DB::connection('pgsql');

        $triggers = $runtime->select(
            "SELECT tgname FROM pg_trigger WHERE tgrelid = 'public.payroll_run_lines'::regclass AND NOT tgisinternal"
        );
        $triggerNames = array_map(
            static fn ($trigger): string => (string) $trigger->tgname,
            $triggers,
        );

        $this->assertContains('payroll_run_lines_insert_draft_only', $triggerNames);
        $this->assertContains('payroll_run_lines_immutable', $triggerNames);
    }

    public function test_payroll_statutory_rule_snapshots_are_tenant_isolated_and_immutable(): void
    {
        $runtime = DB::connection('pgsql');

        $privileges = $runtime->selectOne(<<<'SQL'
SELECT
    has_table_privilege('app_runtime', 'public.regulatory_transaction_rule_snapshots', 'SELECT') AS can_select,
    has_table_privilege('app_runtime', 'public.regulatory_transaction_rule_snapshots', 'INSERT') AS can_insert,
    has_table_privilege('app_runtime', 'public.regulatory_transaction_rule_snapshots', 'UPDATE') AS can_update,
    has_table_privilege('app_runtime', 'public.regulatory_transaction_rule_snapshots', 'DELETE') AS can_delete
SQL);

        $this->assertTrue((bool) $privileges->can_select);
        $this->assertTrue((bool) $privileges->can_insert);
        $this->assertFalse((bool) $privileges->can_update);
        $this->assertFalse((bool) $privileges->can_delete);

        $table = $runtime->selectOne(<<<'SQL'
SELECT c.relrowsecurity, c.relforcerowsecurity,
       EXISTS (
           SELECT 1 FROM pg_policy p
            WHERE p.polrelid = c.oid AND p.polname = 'tenant_isolation'
       ) AS has_tenant_policy
  FROM pg_class c
  JOIN pg_namespace n ON n.oid = c.relnamespace
 WHERE n.nspname = 'public'
   AND c.relname = 'regulatory_transaction_rule_snapshots'
SQL);

        $this->assertNotNull($table);
        $this->assertTrue((bool) $table->relrowsecurity);
        $this->assertTrue((bool) $table->relforcerowsecurity);
        $this->assertTrue((bool) $table->has_tenant_policy);
    }

    public function test_regulatory_rule_snapshot_immutability_trigger_is_installed(): void
    {
        $triggers = DB::connection('pgsql')->select(
            "SELECT tgname FROM pg_trigger WHERE tgrelid = 'public.regulatory_transaction_rule_snapshots'::regclass AND NOT tgisinternal"
        );
        $triggerNames = array_map(
            static fn ($trigger): string => (string) $trigger->tgname,
            $triggers,
        );

        $this->assertContains('regulatory_transaction_rule_snapshots_immutable', $triggerNames);
    }
}
