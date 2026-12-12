<?php

// Geometry fixtures run only on the disposable SQLite connection selected by the harness.
use App\Http\Controllers\Dashboard\FulfillmentController;
use App\Models\Admin;
use App\Models\Mall;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (DB::connection()->getDriverName() !== 'sqlite' || ! str_contains(DB::connection()->getDatabaseName(), 'frontend-parity')) {
    throw new RuntimeException('Disposable geometry database required.');
}
$mall = Mall::firstOrFail();
$store = $mall->stores()->firstOrFail();
$officer = Admin::create(['name' => 'موظف المقارنة', 'email' => 'officer-parity@example.test', 'password' => 'Parity-officer-123', 'status' => 'active', 'mall_id' => $mall->id]);
$officer->roles()->sync([Role::where('name', 'officer')->value('id')]);
app(EnableTwoFactorAuthentication::class)($officer);
$officer->forceFill(['two_factor_confirmed_at' => now()])->save();
$customer = User::where('email', 'browser-check@example.com')->firstOrFail();
$orders = [];
$delivery = ($argv[1] ?? '') === 'delivery';
foreach ($delivery ? [3, 4, 5, 5, 6, 6] : [3, 4] as $i => $status) {
    $order = $customer->orders()->create(['reference' => 'NX-PARITY-COLLECT-'.($i + 1), 'checkout_token' => Str::uuid(), 'request_hash' => str_repeat('c', 64),
        'currency' => 'USD', 'method' => 'pickup', 'payment_method' => 'cash_on_delivery', 'customer_name' => $customer->name,
        'customer_phone' => '12345678', 'customer_city' => 'حلب', 'customer_area' => 'الفرقان', 'items_total' => '178.20', 'delivery_fee' => '0.00', 'total' => '178.20']);
    $order->forceFill(['status' => $status, 'assembled_at' => $status >= 4 ? now() : null])->save();
    if ($delivery && in_array($i, [3, 5], true)) {
        $order->method = 'delivery';$order->delivery_fee = '1.00';$order->total = '179.20';
        $order->customer_address = 'عنوان التوصيل بالتفصيل';$order->save();
    }
    foreach ([0, 1] as $j) {
        $branchStore = $j ? $mall->stores()->firstOrCreate(['slug' => 'parity-second'], ['name' => 'المتجر الثاني', 'category' => 'fashion', 'status' => 'active']) : $store;
        $product = $branchStore->products()->firstOrCreate(['name' => 'منتج المقارنة'], ['category' => 'ملابس', 'price' => '89.10']);
        $branch = $order->subOrders()->create(['reference' => $order->reference.'-'.($j + 1), 'mall_id' => $mall->id, 'store_id' => $branchStore->id,
            'mall_name' => $mall->name, 'store_name' => $j ? 'المتجر الثاني' : $store->name, 'items_total' => '89.10']);
        $branch->forceFill(['status' => $status])->save();
        $branch->items()->create(['product_id' => $product->id, 'name' => 'منتج المقارنة', 'category' => 'ملابس', 'unit_price' => '89.10', 'quantity' => 1, 'line_total' => '89.10', 'image_category' => 'fashion']);
        if ($status >= 4 || $j === 1) {
            $branch->receipt()->create(['admin_id' => $officer->id, 'officer_name' => $officer->name, 'method' => 'qr', 'received_at' => now()]);
        }
    }
    if ($status >= 4) {
        $order->events()->create(['admin_id' => $officer->id, 'actor_name' => $officer->name, 'action' => 'assembled', 'from_status' => 3, 'to_status' => 4]);
    }
    if ($status >= 5) {
        $order->handoff_at = now();$order->save();
        $order->events()->create(['admin_id' => $officer->id, 'actor_name' => $officer->name,
            'action' => $order->method === 'pickup' ? 'pickup_ready' : 'dispatched', 'from_status' => 4, 'to_status' => 5]);
    }
    if ($status === 6) {
        $order->delivered_at = now();$order->payment_status = 'paid';$order->save();
        $order->cashReceipt()->create(['reference' => 'RC-PARITY-'.$i, 'admin_id' => $officer->id,
            'officer_name' => $officer->name, 'receiver_name' => $customer->name, 'amount' => $order->total,
            'currency' => 'USD', 'payment_method' => 'cash_on_delivery', 'collected_at' => now()]);
        $order->events()->create(['admin_id' => $officer->id, 'actor_name' => $officer->name, 'action' => 'delivered', 'from_status' => 5, 'to_status' => 6]);
        foreach ($order->subOrders()->get() as $branch) {$branch->items()->update(['reservation_status' => 'consumed']);}
    }
    $orders[] = $order;
}
Auth::shouldUse('admin');
Auth::guard('admin')->setUser($officer);
$request = Request::create('/fulfillment/dashboard');
$request->setUserResolver(fn () => $officer);
echo json_encode(['orders' => app(FulfillmentController::class)->rows($request), 'active' => $orders[0]->reference, 'packed' => $orders[1]->reference,
    'pickupReady' => $delivery ? $orders[2]->reference : null, 'dispatched' => $delivery ? $orders[3]->reference : null,
    'pickupDelivered' => $delivery ? $orders[4]->reference : null, 'deliveryDelivered' => $delivery ? $orders[5]->reference : null,
    'officer' => $officer->officerData(), 'managerOrders' => Order::with('subOrders.items')->latest('id')->get()->map->customerData()->all(),
    'products' => $store->products()->with(['store', 'colors', 'variants'])->latest('id')->get()->map->vendorData()->all(),
    'vendorOrders' => $store->subOrders()->with(['order', 'items'])->latest('id')->get()->map->vendorData()->all(),
    'vendorOrder' => $orders[0]->subOrders()->with(['order', 'items'])->firstOrFail()->vendorData()], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
