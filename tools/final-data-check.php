<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (DB::connection()->getDriverName() !== 'mysql' || DB::connection()->getDatabaseName() !== 'nexora') {
    throw new RuntimeException('This read-only check is restricted to local nexora/MySQL.');
}
$path = __DIR__.'/../docs/final/local-db-preservation.json';
$mode = $argv[1] ?? '';
if (! in_array($mode, ['before', 'after'], true) || ($mode === 'before' && file_exists($path))) {
    throw new RuntimeException('Use before once, then after; never overwrite a recorded baseline.');
}
$report = $mode === 'before' ? ['date' => '2026-11-28', 'connection' => 'local nexora/MySQL', 'tables' => []]
    : json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
$tables = $mode === 'before' ? array_column(Schema::getTables('nexora'), 'name') : array_keys($report['tables']);
foreach ($tables as $table) {
    if (in_array($table, ['cache', 'cache_locks', 'sessions', 'jobs', 'failed_jobs', 'job_batches'], true)) {
        continue;
    }
    $columns = $mode === 'before' ? Schema::getColumnListing($table) : $report['tables'][$table]['before']['columns'];
    $query = DB::table($table)->select($columns);
    if ($mode === 'after' && $table === 'migrations') {
        $query->where('migration', '<>', '2026_11_28_000021_add_map_slot_to_stores');
    }
    $rows = $query->get()->map(fn ($row) => json_encode($row, JSON_THROW_ON_ERROR))->sort()->values()->all();
    $snapshot = ['rows' => count($rows), 'sha256' => hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR)), 'columns' => $columns];
    if ($mode === 'before') {
        $report['tables'][$table]['before'] = $snapshot;
    } else {
        $report['tables'][$table]['after'] = $snapshot;
        $report['tables'][$table]['preserved'] = $snapshot === $report['tables'][$table]['before'];
        $report['tables'][$table]['added_columns'] = array_values(array_diff(Schema::getColumnListing($table), $columns));
    }
}
if ($mode === 'after') {
    $report['preserved'] = collect($report['tables'])->every(fn ($table) => $table['preserved']);
    $report['map_schema_present'] = Schema::hasColumn('stores', 'map_slot');
    $report['map_migration_applied'] = DB::table('migrations')->where('migration', '2026_11_28_000021_add_map_slot_to_stores')->exists();
}
file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL);
echo json_encode(['mode' => $mode, 'tables' => count($report['tables']), 'preserved' => $report['preserved'] ?? null]).PHP_EOL;
exit(($report['preserved'] ?? true) ? 0 : 1);
