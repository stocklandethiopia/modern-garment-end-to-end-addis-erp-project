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

        $outputPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'erp-schema-catalog-'.bin2hex(random_bytes(12)).'.json';

        try {
            $exitCode = Artisan::call('erp:database-catalog', [
                '--schema' => 'public',
                '--format' => 'json',
                '--output' => $outputPath,
            ]);

            self::assertSame(0, $exitCode, Artisan::output());
            self::assertFileExists($outputPath);
            self::assertGreaterThan(0, filesize($outputPath));

            $catalog = json_decode(
                (string) file_get_contents($outputPath),
                true,
                512,
                JSON_THROW_ON_ERROR,
            );
        } finally {
            if (is_file($outputPath)) {
                unlink($outputPath);
            }
        }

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

        self::assertSame([
            'migrations',
            'password_reset_tokens',
            'personal_access_tokens',
            'users',
        ], $catalog['summary']['tables_without_forced_rls']);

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
