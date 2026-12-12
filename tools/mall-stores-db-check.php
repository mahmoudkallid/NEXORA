<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Hash existing rows without exporting credentials or private account fields.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (DB::connection()->getDriverName() !== 'mysql' || DB::connection()->getDatabaseName() !== 'nexora') {
    throw new RuntimeException('This read-only data check is for local nexora/MySQL only.');
}
$path = __DIR__.'/../docs/mall-stores/local-db-preservation.json';
$mode = $argv[1] ?? '';
if (! in_array($mode, ['before', 'after'], true)) {
    throw new InvalidArgumentException('Expected before or after.');
}
if ($mode === 'before' && file_exists($path)) {
    throw new RuntimeException('Preserve the existing baseline; do not overwrite it.');
}
$report = $mode === 'after' ? json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : [
    'date' => '2026-11-25', 'connection' => 'local nexora/MySQL', 'tables' => [],
];
$tables = ['malls', 'stores', 'admins', 'users', 'roles', 'role_abilities', 'role_user'];
foreach ($tables as $table) {
    $columns = $mode === 'before' ? Schema::getColumnListing($table) : $report['tables'][$table]['columns'];
    $rows = DB::table($table)->select($columns)->get()->map(fn ($row) => json_encode($row, JSON_THROW_ON_ERROR))->sort()->values()->all();
    $snapshot = ['count' => count($rows), 'sha256' => hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR))];
    if ($mode === 'before') {
        $report['tables'][$table] = ['columns' => $columns, 'before' => $snapshot];
    } else {
        $report['tables'][$table]['after'] = $snapshot;
        $report['tables'][$table]['preserved'] = $snapshot === $report['tables'][$table]['before'];
    }
}
if ($mode === 'after') {
    $report['preserved'] = collect($report['tables'])->every(fn ($table) => $table['preserved']);
    $report['new_schema'] = Schema::hasTable('floors') && Schema::hasColumns('stores', ['floor_id', 'category', 'unit', 'pending_approval', 'version']);
    $report['existing_stores_unassigned'] = DB::table('stores')->whereNotNull('floor_id')->count() === 0;
}
if (! is_dir(dirname($path))) {
    mkdir(dirname($path), 0777, true);
}
file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL);
echo json_encode(['mode' => $mode, 'counts' => collect($report['tables'])->map(fn ($table) => $table[$mode]['count']), 'preserved' => $report['preserved'] ?? null, 'new_schema' => $report['new_schema'] ?? null], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
if ($mode === 'after' && (! $report['preserved'] || ! $report['new_schema'])) {
    exit(1);
}
