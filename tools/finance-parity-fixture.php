<?php

// Equal-content financial fixtures exist only inside the geometry harness's disposable database.
use App\Http\Controllers\Dashboard\AdminPageController;
use App\Models\Admin;
use App\Models\User;
use App\Models\VendorEarning;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (DB::connection()->getDriverName() !== 'sqlite' || ! str_contains(DB::connection()->getDatabaseName(), 'frontend-parity')) {
    throw new RuntimeException('Disposable geometry database required.');
}
$manager = Admin::where('email', 'manager-parity@example.test')->firstOrFail();
$mall = $manager->mall;
$vendor = User::where('email', 'vendor-parity@example.test')->firstOrFail();
$store = $vendor->store;
$product = $store->products()->where('price', '89.10')->firstOrFail();
$customer = User::where('email', 'browser-check@example.com')->firstOrFail();
$contract = $mall->contracts()->create(['reference' => 'CT-PARITY-ONE', 'store_id' => $store->id, 'creation_token' => Str::uuid(), 'request_hash' => str_repeat('f', 64)]);
$contract->revisions()->create(['starts_on' => now()->subMonth()->toDateString(), 'ends_on' => now()->addYear()->toDateString(), 'basis_points' => 225,
    'paused' => false, 'action' => 'create', 'note' => 'عقد المقارنة', 'effective_at' => now()->subDay(), 'admin_id' => $manager->id, 'actor_name' => $manager->name]);
foreach ([6, 0] as $index => $status) {
    $order = $customer->orders()->create(['reference' => 'NX-PARITY-FINANCE-'.$index, 'checkout_token' => Str::uuid(), 'request_hash' => str_repeat('e', 64),
        'currency' => 'USD', 'method' => 'delivery', 'payment_method' => 'cash_on_delivery', 'customer_name' => $customer->name, 'customer_phone' => '12345678',
        'customer_city' => 'حلب', 'customer_area' => 'الفرقان', 'customer_address' => 'عنوان المقارنة', 'items_total' => '178.20', 'delivery_fee' => '1.00', 'total' => '179.20']);
    $order->forceFill(['status' => $status, 'payment_status' => $status === 6 ? 'paid' : 'unpaid', 'created_at' => now()->subHours(2 - $index),
        'assembled_at' => $status === 6 ? now() : null, 'handoff_at' => $status === 6 ? now() : null, 'delivered_at' => $status === 6 ? now() : null])->save();
    $branch = $order->subOrders()->create(['reference' => $order->reference.'-1', 'mall_id' => $mall->id, 'store_id' => $store->id, 'mall_name' => $mall->name, 'store_name' => $store->name, 'items_total' => '178.20']);
    $branch->forceFill(['status' => $status, 'commission_basis_points' => 225, 'commission_source' => $contract->reference, 'commission_captured_at' => $order->created_at])->save();
    $item = $branch->items()->create(['product_id' => $product->id, 'name' => $product->name, 'category' => $product->category, 'unit_price' => '89.10', 'quantity' => 2, 'line_total' => '178.20', 'image_category' => 'fashion']);
    if ($status === 6) {
        $item->forceFill(['reservation_status' => 'consumed'])->save();
        $receipt = $order->cashReceipt()->create(['reference' => 'RC-PARITY-FINANCE', 'admin_id' => $manager->id, 'officer_name' => $manager->name,
            'receiver_name' => $customer->name, 'amount' => $order->total, 'currency' => 'USD', 'payment_method' => 'cash_on_delivery', 'collected_at' => now()]);
        DB::transaction(function () use ($mall, $order, $branch, $receipt) {
            $mall->newQuery()->whereKey($mall->id)->lockForUpdate()->firstOrFail();
            $branch->setRelation('order', $order);
            VendorEarning::post($branch, $receipt);
        });
    }
}
Auth::shouldUse('admin');
Auth::guard('admin')->setUser($manager);
$request = Request::create('/admin/dashboard');
$request->setUserResolver(fn () => $manager);
$data = app(AdminPageController::class)->index($request)->getOriginalContent()->getData()['adminData'];
$wallet = $store->fresh()->walletData();
$prototypeWallet = ['gross' => 356.40, 'pending' => 178.20, 'commission' => 4.01, 'net' => 174.19,
    'entries' => collect($wallet['orders'])->map(fn ($row) => ['id' => $row['id'], 'createdAt' => $row['createdAt'], 'total' => (float) $row['total'],
        'percent' => (float) $row['percent'], 'commission' => (float) ($row['earning']['commission'] ?? 0), 'net' => (float) ($row['earning']['net'] ?? 0), 'delivered' => (bool) $row['earning']])->all()];
echo json_encode(['manager' => $data, 'contract' => $contract->reference, 'wallet' => $wallet, 'prototypeWallet' => $prototypeWallet,
    'vendorOrders' => $store->subOrders()->with('items', 'order')->latest('id')->get()->map->vendorData()->all()], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
