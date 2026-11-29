<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class DatabaseSchemaCatalogCommandTest extends TestCase
{
    public function test_catalog_command_exports_postgresql_schema_and_security_metadata(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('The database schema catalog requires PostgreSQL.');
        }

        $exitCode = Artisan::call('erp:database-catalog', [
            '--schema' => 'public',
            '--format' => 'json',
        ]);

        self::assertSame(0, $exitCode, Artisan::output());

        $catalog = json_decode(trim(Artisan::output()), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('public', $catalog['schema']);
        self::assertNotEmpty($catalog['postgresql_version']);
        self::assertGreaterThan(0, $catalog['summary']['table_count']);
        self::assertGreaterThan(0, $catalog['summary']['column_count']);

        self::assertArrayHasKey('supplier_accounts', $catalog['tables']);
        self::assertArrayHasKey('tenant_id', array_column(
            $catalog['tables']['supplier_accounts']['columns'],
            null,
            'name',
        ));
        self::assertTrue($catalog['tables']['supplier_accounts']['row_level_security']['enabled']);
        self::assertTrue($catalog['tables']['supplier_accounts']['row_level_security']['forced']);
        self::assertNotEmpty($catalog['tables']['supplier_accounts']['policies']);
        self::assertNotEmpty($catalog['tables']['supplier_accounts']['indexes']);

        $purchaseOrderRelationships = array_values(array_filter(
            $catalog['relationships'],
            fn (array $relationship): bool => $relationship['source_table'] === 'purchase_order_lines'
                && $relationship['target_table'] === 'purchase_orders',
        ));

        self::assertNotEmpty($purchaseOrderRelationships);
        self::assertContains(
            'purchase_order_id',
            array_column(
                array_merge(...array_map(
                    fn (array $relationship): array => $relationship['columns'],
                    $purchaseOrderRelationships,
                )),
                'source_column',
            ),
        );
    }

    public function test_catalog_command_rejects_unsafe_schema_identifiers(): void
    {
        $exitCode = Artisan::call('erp:database-catalog', [
            '--schema' => 'public;DROP_TABLE',
            '--format' => 'json',
        ]);

        self::assertSame(2, $exitCode);
        self::assertStringContainsString('valid, non-system PostgreSQL schema identifier', Artisan::output());
    }

    public function test_catalog_command_rejects_unimplemented_output_formats(): void
    {
        $exitCode = Artisan::call('erp:database-catalog', [
            '--schema' => 'public',
            '--format' => 'csv',
        ]);

        self::assertSame(2, $exitCode);
        self::assertStringContainsString('Only JSON output is currently supported', Artisan::output());
    }
}
