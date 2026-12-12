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
$path = __DIR__.'/../docs/translation/local-db-preservation.json';
$mode = $argv[1] ?? '';
if (! in_array($mode, ['before', 'after', 'roles'], true)) {
    throw new InvalidArgumentException('Expected before or after.');
}
if ($mode === 'before' && file_exists($path)) {
    throw new RuntimeException('Preserve the existing baseline; do not overwrite it.');
}
if ($mode === 'roles') {
    $report = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    $rows = DB::table('role_abilities')->select($report['tables']['role_abilities']['columns'])->get()->map(fn ($row) => json_encode($row, JSON_THROW_ON_ERROR))->sort()->values()->all();
    if (hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR)) !== $report['tables']['role_abilities']['before']['sha256']) {
        throw new RuntimeException('Role baseline changed before migration.');
    }
    $report['tables']['role_abilities']['row_ids'] = DB::table('role_abilities')->pluck('id')->all();
    file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL);
    echo "Recorded existing role IDs without changing permissions.\n";
    exit;
}
$report = $mode === 'after' ? json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : [
    'date' => '2026-11-27', 'connection' => 'local nexora/MySQL', 'tables' => [],
];
$tables = ['malls', 'stores', 'admins', 'users', 'roles', 'role_abilities', 'role_user', 'floors', 'products', 'product_colors', 'product_variants', 'shopping_carts', 'cart_items', 'favorites', 'shopping_imports', 'orders', 'sub_orders', 'order_items', 'order_events', 'fulfillment_receipts', 'order_cash_receipts', 'mall_preferences', 'commission_rates', 'store_contracts', 'contract_revisions', 'vendor_earnings', 'vendor_payouts', 'offers', 'offer_reviews', 'store_preferences', 'platform_preferences', 'operation_events', 'portal_notices'];
foreach ($tables as $table) {
    $columns = $mode === 'before' ? Schema::getColumnListing($table) : $report['tables'][$table]['columns'];
    $query = DB::table($table)->select($columns);
    if ($mode === 'after' && isset($report['tables'][$table]['row_ids'])) {
        $query->whereIn('id', $report['tables'][$table]['row_ids']);
        $report['tables'][$table]['new_rows'] = DB::table($table)->whereNotIn('id', $report['tables'][$table]['row_ids'])->count();
    }
    $rows = $query->get()->map(fn ($row) => json_encode($row, JSON_THROW_ON_ERROR))->sort()->values()->all();
    $snapshot = ['count' => count($rows), 'sha256' => hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR))];
    if ($mode === 'before') {
        $report['tables'][$table] = ['columns' => $columns, 'before' => $snapshot] + ($table === 'role_abilities' ? ['row_ids' => DB::table($table)->pluck('id')->all()] : []);
    } else {
        $report['tables'][$table]['after'] = $snapshot;
        $report['tables'][$table]['preserved'] = $snapshot === $report['tables'][$table]['before'];
    }
}
if ($mode === 'after') {
    $report['preserved'] = collect($report['tables'])->every(fn ($table) => $table['preserved']);
    $report['translation_schema_present'] = Schema::hasTable('content_translations') && collect(['malls', 'stores', 'products', 'floors'])->every(fn ($name) => Schema::hasColumn($name, 'translation_version'));
    $report['operations_schema_present'] = Schema::hasTable('offers') && Schema::hasTable('portal_notices');
    $report['finance_schema_present'] = Schema::hasTable('vendor_earnings') && Schema::hasTable('vendor_payouts') && Schema::hasTable('store_contracts');
    $report['delivery_schema_present'] = Schema::hasTable('order_cash_receipts') && Schema::hasColumn('orders', 'cancelled_at');
    $report['fulfillment_schema_present'] = Schema::hasTable('fulfillment_receipts') && Schema::hasColumn('sub_orders', 'collection_nonce') && Schema::hasColumn('orders', 'assembled_at');
    $report['orders_schema_present'] = Schema::hasTable('orders') && Schema::hasTable('sub_orders') && Schema::hasTable('order_items') && Schema::hasTable('order_events');
}
if (! is_dir(dirname($path))) {
    mkdir(dirname($path), 0777, true);
}
file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL);
echo json_encode(['mode' => $mode, 'counts' => collect($report['tables'])->map(fn ($table) => $table[$mode]['count']), 'preserved' => $report['preserved'] ?? null, 'orders_schema_present' => $report['orders_schema_present'] ?? null], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
if ($mode === 'after' && (! $report['preserved'] || ! $report['orders_schema_present'] || ! $report['fulfillment_schema_present'] || ! $report['delivery_schema_present'] || ! $report['finance_schema_present'] || ! $report['operations_schema_present'] || ! $report['translation_schema_present'])) {
    exit(1);
}
