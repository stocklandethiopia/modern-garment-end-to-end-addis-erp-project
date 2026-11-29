<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use JsonException;
use RuntimeException;
use Throwable;

final class ExportPostgresSchemaCatalog extends Command
{
    protected $signature = 'erp:database-catalog
                            {--schema=public : PostgreSQL schema to inspect}
                            {--format=json : Output format (json)}
                            {--output= : Optional JSON output file path}';

    protected $description = 'Export PostgreSQL schema metadata, relationships and row-security controls without reading business rows';

    public function handle(): int
    {
        $schema = (string) $this->option('schema');
        $format = (string) $this->option('format');

        if (! preg_match('/\A[a-z_][a-z0-9_]*\z/D', $schema)
            || in_array($schema, ['pg_catalog', 'information_schema'], true)) {
            $this->error('Schema must be a valid, non-system PostgreSQL schema identifier.');

            return self::INVALID;
        }

        if ($format !== 'json') {
            $this->error('Only JSON output is currently supported.');

            return self::INVALID;
        }

        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql') {
            $this->error('The database catalog exporter requires PostgreSQL.');

            return self::FAILURE;
        }

        try {
            $server = $connection->selectOne(<<<'SQL'
                SELECT
                    current_database() AS database_name,
                    current_setting('server_version') AS postgresql_version,
                    current_user AS reader_role
                SQL);

            $tables = [];

            foreach ($connection->select(<<<'SQL'
                SELECT
                    relation.relname AS table_name,
                    CASE relation.relkind
                        WHEN 'p' THEN 'partitioned_table'
                        ELSE 'table'
                    END AS relation_type,
                    COALESCE(obj_description(relation.oid, 'pg_class'), '') AS description,
                    pg_get_userbyid(relation.relowner) AS table_owner,
                    relation.relrowsecurity AS rls_enabled,
                    relation.relforcerowsecurity AS rls_forced
                FROM pg_class AS relation
                INNER JOIN pg_namespace AS namespace
                    ON namespace.oid = relation.relnamespace
                WHERE namespace.nspname = ?
                  AND relation.relkind IN ('r', 'p')
                  AND relation.relpersistence <> 't'
                ORDER BY relation.relname
                SQL, [$schema]) as $row) {
                $tables[$row->table_name] = [
                    'relation_type' => $row->relation_type,
                    'description' => $row->description,
                    'owner' => $row->table_owner,
                    'row_level_security' => [
                        'enabled' => $this->databaseBoolean($row->rls_enabled),
                        'forced' => $this->databaseBoolean($row->rls_forced),
                    ],
                    'columns' => [],
                    'constraints' => [],
                    'indexes' => [],
                    'policies' => [],
                    'grants' => [],
                ];
            }

            $columns = $connection->select(<<<'SQL'
                SELECT
                    relation.relname AS table_name,
                    attribute.attnum AS ordinal_position,
                    attribute.attname AS column_name,
                    format_type(attribute.atttypid, attribute.atttypmod) AS data_type,
                    NOT attribute.attnotnull AS is_nullable,
                    pg_get_expr(default_value.adbin, default_value.adrelid) AS default_expression,
                    attribute.attidentity AS identity_kind,
                    attribute.attgenerated AS generated_kind,
                    col_description(relation.oid, attribute.attnum) AS description
                FROM pg_class AS relation
                INNER JOIN pg_namespace AS namespace
                    ON namespace.oid = relation.relnamespace
                INNER JOIN pg_attribute AS attribute
                    ON attribute.attrelid = relation.oid
                LEFT JOIN pg_attrdef AS default_value
                    ON default_value.adrelid = relation.oid
                   AND default_value.adnum = attribute.attnum
                WHERE namespace.nspname = ?
                  AND relation.relkind IN ('r', 'p')
                  AND attribute.attnum > 0
                  AND NOT attribute.attisdropped
                ORDER BY relation.relname, attribute.attnum
                SQL, [$schema]);

            foreach ($columns as $row) {
                if (! isset($tables[$row->table_name])) {
                    continue;
                }

                $tables[$row->table_name]['columns'][] = [
                    'ordinal_position' => (int) $row->ordinal_position,
                    'name' => $row->column_name,
                    'type' => $row->data_type,
                    'nullable' => $this->databaseBoolean($row->is_nullable),
                    'default' => $row->default_expression,
                    'identity_kind' => $row->identity_kind,
                    'generated_kind' => $row->generated_kind,
                    'description' => $row->description,
                ];
            }

            $constraints = $connection->select(<<<'SQL'
                SELECT
                    relation.relname AS table_name,
                    constraint_row.conname AS constraint_name,
                    constraint_row.contype AS constraint_kind,
                    pg_get_constraintdef(constraint_row.oid, true) AS definition,
                    constraint_row.convalidated AS validated,
                    constraint_row.condeferrable AS is_deferrable,
                    constraint_row.condeferred AS initially_deferred
                FROM pg_constraint AS constraint_row
                INNER JOIN pg_class AS relation
                    ON relation.oid = constraint_row.conrelid
                INNER JOIN pg_namespace AS namespace
                    ON namespace.oid = relation.relnamespace
                WHERE namespace.nspname = ?
                ORDER BY relation.relname, constraint_row.conname
                SQL, [$schema]);

            $constraintTypes = [
                'p' => 'PRIMARY KEY',
                'f' => 'FOREIGN KEY',
                'u' => 'UNIQUE',
                'c' => 'CHECK',
                'x' => 'EXCLUSION',
            ];

            foreach ($constraints as $row) {
                if (! isset($tables[$row->table_name])) {
                    continue;
                }

                $tables[$row->table_name]['constraints'][] = [
                    'name' => $row->constraint_name,
                    'type' => $constraintTypes[$row->constraint_kind] ?? 'OTHER',
                    'definition' => $row->definition,
                    'validated' => $this->databaseBoolean($row->validated),
                    'deferrable' => $this->databaseBoolean($row->is_deferrable),
                    'initially_deferred' => $this->databaseBoolean($row->initially_deferred),
                ];
            }

            $foreignKeyRows = $connection->select(<<<'SQL'
                SELECT
                    source_relation.relname AS source_table,
                    source_namespace.nspname AS source_schema,
                    source_attribute.attname AS source_column,
                    target_relation.relname AS target_table,
                    target_namespace.nspname AS target_schema,
                    target_attribute.attname AS target_column,
                    constraint_row.conname AS constraint_name,
                    source_key.ordinal_position AS column_ordinal,
                    CASE constraint_row.confupdtype
                        WHEN 'a' THEN 'NO ACTION'
                        WHEN 'r' THEN 'RESTRICT'
                        WHEN 'c' THEN 'CASCADE'
                        WHEN 'n' THEN 'SET NULL'
                        WHEN 'd' THEN 'SET DEFAULT'
                    END AS on_update,
                    CASE constraint_row.confdeltype
                        WHEN 'a' THEN 'NO ACTION'
                        WHEN 'r' THEN 'RESTRICT'
                        WHEN 'c' THEN 'CASCADE'
                        WHEN 'n' THEN 'SET NULL'
                        WHEN 'd' THEN 'SET DEFAULT'
                    END AS on_delete,
                    constraint_row.condeferrable AS is_deferrable,
                    constraint_row.condeferred AS initially_deferred,
                    pg_get_constraintdef(constraint_row.oid, true) AS definition
                FROM pg_constraint AS constraint_row
                INNER JOIN pg_class AS source_relation
                    ON source_relation.oid = constraint_row.conrelid
                INNER JOIN pg_namespace AS source_namespace
                    ON source_namespace.oid = source_relation.relnamespace
                INNER JOIN pg_class AS target_relation
                    ON target_relation.oid = constraint_row.confrelid
                INNER JOIN pg_namespace AS target_namespace
                    ON target_namespace.oid = target_relation.relnamespace
                CROSS JOIN LATERAL unnest(constraint_row.conkey)
                    WITH ORDINALITY AS source_key(attnum, ordinal_position)
                INNER JOIN LATERAL unnest(constraint_row.confkey)
                    WITH ORDINALITY AS target_key(attnum, ordinal_position)
                    ON target_key.ordinal_position = source_key.ordinal_position
                INNER JOIN pg_attribute AS source_attribute
                    ON source_attribute.attrelid = source_relation.oid
                   AND source_attribute.attnum = source_key.attnum
                INNER JOIN pg_attribute AS target_attribute
                    ON target_attribute.attrelid = target_relation.oid
                   AND target_attribute.attnum = target_key.attnum
                WHERE constraint_row.contype = 'f'
                  AND source_namespace.nspname = ?
                ORDER BY source_relation.relname, constraint_row.conname, source_key.ordinal_position
                SQL, [$schema]);

            $relationships = [];

            foreach ($foreignKeyRows as $row) {
                $key = $row->source_schema.'.'.$row->source_table.'.'.$row->constraint_name;

                if (! isset($relationships[$key])) {
                    $relationships[$key] = [
                        'constraint' => $row->constraint_name,
                        'source_schema' => $row->source_schema,
                        'source_table' => $row->source_table,
                        'target_schema' => $row->target_schema,
                        'target_table' => $row->target_table,
                        'columns' => [],
                        'on_update' => $row->on_update,
                        'on_delete' => $row->on_delete,
                        'deferrable' => $this->databaseBoolean($row->is_deferrable),
                        'initially_deferred' => $this->databaseBoolean($row->initially_deferred),
                        'definition' => $row->definition,
                    ];
                }

                $relationships[$key]['columns'][] = [
                    'ordinal_position' => (int) $row->column_ordinal,
                    'source_column' => $row->source_column,
                    'target_column' => $row->target_column,
                ];
            }

            $indexes = $connection->select(
                'SELECT tablename AS table_name, indexname AS index_name, indexdef AS definition
                 FROM pg_indexes
                 WHERE schemaname = ?
                 ORDER BY tablename, indexname',
                [$schema],
            );

            foreach ($indexes as $row) {
                if (isset($tables[$row->table_name])) {
                    $tables[$row->table_name]['indexes'][] = [
                        'name' => $row->index_name,
                        'definition' => $row->definition,
                    ];
                }
            }

            $policies = $connection->select(
                'SELECT tablename AS table_name, policyname AS policy_name,
                        permissive, roles::text AS roles, cmd AS command,
                        qual AS using_expression, with_check AS check_expression
                 FROM pg_policies
                 WHERE schemaname = ?
                 ORDER BY tablename, policyname',
                [$schema],
            );

            foreach ($policies as $row) {
                if (isset($tables[$row->table_name])) {
                    $tables[$row->table_name]['policies'][] = [
                        'name' => $row->policy_name,
                        'permissive' => $row->permissive,
                        'roles' => $row->roles,
                        'command' => $row->command,
                        'using' => $row->using_expression,
                        'with_check' => $row->check_expression,
                    ];
                }
            }

            $grants = $connection->select(
                'SELECT table_name, grantee, privilege_type, is_grantable
                 FROM information_schema.role_table_grants
                 WHERE table_schema = ?
                 ORDER BY table_name, grantee, privilege_type',
                [$schema],
            );

            foreach ($grants as $row) {
                if (isset($tables[$row->table_name])) {
                    $tables[$row->table_name]['grants'][] = [
                        'grantee' => $row->grantee,
                        'privilege' => $row->privilege_type,
                        'grantable' => $this->databaseBoolean($row->is_grantable),
                    ];
                }
            }

            $tablesWithRls = 0;
            $tablesWithForcedRls = 0;
            $columnCount = 0;
            $constraintCount = 0;
            $indexCount = 0;
            $tablesWithoutRls = [];
            $tablesWithoutForcedRls = [];

            foreach ($tables as $tableName => $table) {
                $tablesWithRls += $table['row_level_security']['enabled'] ? 1 : 0;
                $tablesWithForcedRls += $table['row_level_security']['forced'] ? 1 : 0;

                if (! $table['row_level_security']['enabled']) {
                    $tablesWithoutRls[] = $tableName;
                }

                if (! $table['row_level_security']['forced']) {
                    $tablesWithoutForcedRls[] = $tableName;
                }

                $columnCount += count($table['columns']);
                $constraintCount += count($table['constraints']);
                $indexCount += count($table['indexes']);
            }

            $catalog = [
                'format_version' => '1.0.0',
                'generated_at' => now('UTC')->toIso8601String(),
                'database' => $server->database_name,
                'schema' => $schema,
                'postgresql_version' => $server->postgresql_version,
                'reader_role' => $server->reader_role,
                'summary' => [
                    'table_count' => count($tables),
                    'column_count' => $columnCount,
                    'constraint_count' => $constraintCount,
                    'index_count' => $indexCount,
                    'foreign_key_relationship_count' => count($relationships),
                    'tables_with_rls_enabled' => $tablesWithRls,
                    'tables_with_rls_forced' => $tablesWithForcedRls,
                    'tables_without_rls_enabled_count' => count($tablesWithoutRls),
                    'tables_without_rls_enabled' => $tablesWithoutRls,
                    'tables_without_forced_rls_count' => count($tablesWithoutForcedRls),
                    'tables_without_forced_rls' => $tablesWithoutForcedRls,
                ],
                'tables' => $tables,
                'relationships' => array_values($relationships),
            ];

            $json = json_encode(
                $catalog,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            );

            $outputPath = $this->option('output');

            if (is_string($outputPath) && $outputPath !== '') {
                $this->writeCatalogFile($outputPath, $json);
                $this->info('PostgreSQL schema catalog written.');
            } else {
                $this->output->writeln($json);
            }

            return self::SUCCESS;
        } catch (JsonException $exception) {
            report($exception);
            $this->error('The PostgreSQL schema catalog could not be encoded as JSON.');

            return self::FAILURE;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('The PostgreSQL schema catalog export failed. Review the protected application log.');

            return self::FAILURE;
        }
    }

    private function writeCatalogFile(string $path, string $json): void
    {
        $handle = @fopen($path, 'xb');

        if ($handle === false) {
            throw new RuntimeException('The catalog output file could not be created. Choose a new writable path.');
        }

        $contents = $json.PHP_EOL;
        $length = strlen($contents);
        $written = 0;

        try {
            while ($written < $length) {
                $count = fwrite($handle, substr($contents, $written));

                if ($count === false || $count === 0) {
                    throw new RuntimeException('The catalog output file could not be written completely.');
                }

                $written += $count;
            }

            if (! fflush($handle)) {
                throw new RuntimeException('The catalog output file could not be flushed.');
            }
        } catch (Throwable $exception) {
            fclose($handle);
            @unlink($path);

            throw $exception;
        }

        fclose($handle);
    }

    private function databaseBoolean(mixed $value): bool
    {
        return $value === true
            || $value === 1
            || $value === '1'
            || $value === 't'
            || $value === 'true';
    }
}
