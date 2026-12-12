<?php

use App\Models\Order;
use App\Models\User;
use App\Models\VendorEarning;
use App\Models\VendorPayout;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';$app->make(Kernel::class)->bootstrap();
if (DB::connection()->getDriverName() !== 'sqlite' || ! str_contains(DB::connection()->getDatabaseName(), 'finance-browser')) {throw new RuntimeException('Disposable wallet display database required.');}
$customer = User::where('email', 'shopping-a@example.test')->firstOrFail();$vendor = User::where('email', 'vendor-0@example.test')->firstOrFail();$store = $vendor->store;
$order = $customer->orders()->create(['reference' => 'NX-'.Str::ulid(), 'checkout_token' => Str::uuid(), 'request_hash' => str_repeat('d', 64),
    'currency' => 'USD', 'method' => 'pickup', 'payment_method' => 'cash_on_delivery', 'customer_name' => $customer->name, 'customer_phone' => '12345678',
    'customer_city' => 'حلب', 'customer_area' => 'الفرقان', 'items_total' => '178.20', 'delivery_fee' => '0.00', 'total' => '178.20']);
$order->forceFill(['status' => 6, 'payment_status' => 'paid', 'assembled_at' => now(), 'handoff_at' => now(), 'delivered_at' => now()])->save();
$branch = $order->subOrders()->create(['reference' => $order->reference.'-1', 'mall_id' => $store->mall_id, 'store_id' => $store->id, 'mall_name' => $store->mall->name, 'store_name' => $store->name, 'items_total' => '178.20']);
$branch->forceFill(['status' => 6, 'commission_basis_points' => 225, 'commission_source' => 'default', 'commission_captured_at' => now()])->save();
$item = $branch->items()->create(['product_id' => $store->products()->firstOrFail()->id, 'name' => 'منتج الطلب', 'category' => 'ملابس', 'unit_price' => '89.10', 'quantity' => 2, 'line_total' => '178.20', 'image_category' => 'fashion']);
$item->forceFill(['reservation_status' => 'consumed'])->save();
$receipt = $order->cashReceipt()->create(['reference' => 'RC-'.Str::ulid(), 'officer_name' => 'موظف الفحص', 'receiver_name' => $customer->name, 'amount' => '178.20', 'currency' => 'USD', 'payment_method' => 'cash_on_delivery', 'collected_at' => now()]);
DB::transaction(function () use ($branch, $order, $receipt) {$branch->setRelation('order', $order);VendorEarning::post($branch, $receipt);});
$payout = VendorPayout::create(['reference' => 'PO-'.Str::ulid(), 'token' => Str::uuid(), 'request_hash' => str_repeat('c', 64), 'mall_id' => $store->mall_id,
    'store_id' => $store->id, 'actor_name' => 'مدير الفحص', 'amount' => '40.00', 'currency' => 'USD', 'receiver_name' => 'التاجر المستلم', 'payment_reference' => 'CASH-001', 'paid_at' => now()]);
echo json_encode(['order' => $branch->reference, 'payout' => $payout->reference], JSON_THROW_ON_ERROR);
