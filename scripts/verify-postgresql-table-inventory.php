<?php

declare(strict_types=1);

/** Verify that the exact CI PostgreSQL schema matches the reviewed WP register. */
$catalogPath = $argv[1] ?? null;
$registerPath = $argv[2] ?? null;
if (!$catalogPath || !$registerPath || !is_file($catalogPath) || !is_file($registerPath)) {
    fwrite(STDERR, "Usage: php verify-postgresql-table-inventory.php <catalog.json> <inventory.csv>\n");
    exit(2);
}
try {
    $catalog = json_decode((string) file_get_contents($catalogPath), true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $e) {
    fwrite(STDERR, "Invalid catalog JSON: {$e->getMessage()}\n");
    exit(2);
}
$h = fopen($registerPath, 'rb');
if ($h === false || fgetcsv($h) !== ['table_name', 'primary_work_package', 'scope_note']) {
    fwrite(STDERR, "Cannot open inventory or unexpected CSV header.\n");
    exit(2);
}
$expected = [];
while (($row = fgetcsv($h)) !== false) {
    if (count($row) !== 3 || $row[0] === '' || !preg_match('/^WP-(?:0[2-9]|1[0-6])$/', $row[1]) || isset($expected[$row[0]])) {
        fwrite(STDERR, "Malformed or duplicate inventory row.\n");
        exit(2);
    }
    $expected[$row[0]] = $row[1];
}
fclose($h);
$tables = $catalog['tables'] ?? null;
$s = $catalog['summary'] ?? null;
if (!is_array($tables) || !is_array($s)) {
    fwrite(STDERR, "Catalog missing tables or summary.\n");
    exit(2);
}
$expectedNames = array_keys($expected); $actualNames = array_keys($tables);
sort($expectedNames); sort($actualNames);
$errors = [];
if ($expectedNames !== $actualNames) {
    $errors[] = 'Table-set difference; missing: '.implode(',', array_diff($expectedNames, $actualNames)).'; unexpected: '.implode(',', array_diff($actualNames, $expectedNames));
}
$exceptions = ['migrations','password_reset_tokens','personal_access_tokens','users'];
$expectedTableCount = count($expected);
$expectedForcedRlsCount = $expectedTableCount - count($exceptions);
$metrics = [
    'table_count' => $expectedTableCount,
    'tables_with_rls_enabled' => $expectedForcedRlsCount,
    'tables_with_rls_forced' => $expectedForcedRlsCount,
];
foreach ($metrics as $key=>$value) {
    if (($s[$key]??null)!==$value) {
        $errors[] = "{$key} expected {$value} from the reviewed table register, got ".(string)($s[$key]??'missing');
    }
}
$actualExceptions = $s['tables_without_forced_rls']??[];
sort($exceptions); sort($actualExceptions);
if ($exceptions !== $actualExceptions) $errors[] = 'Unforced RLS set changed: '.implode(',', $actualExceptions);
foreach ($tables as $name=>$table) {
    $rls = $table['row_level_security']??[]; $exception = in_array($name,$exceptions,true);
    if ($exception && (($rls['enabled']??true)||($rls['forced']??true))) $errors[] = "{$name} documented exception changed.";
    if (!$exception && (!(bool)($rls['enabled']??false)||!(bool)($rls['forced']??false))) $errors[] = "{$name} must have RLS enabled and forced.";
}
if ($errors) { fwrite(STDERR,"PostgreSQL table inventory FAIL:\n - ".implode("\n - ",$errors)."\n"); exit(1); }
echo "PostgreSQL table inventory PASS: {$s['table_count']} tables, {$s['column_count']} columns, {$s['constraint_count']} constraints, {$s['index_count']} indexes, {$s['foreign_key_relationship_count']} FK relationships; {$s['tables_with_rls_forced']} forced-RLS tables; four documented global/framework review boundaries.\\n";
