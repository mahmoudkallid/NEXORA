<?php

// Equal-content fixtures, exclusively for the disposable frontend geometry database.
use App\Http\Controllers\Dashboard\AdminPageController;
use App\Http\Controllers\Dashboard\OwnerDataController;
use App\Models\Admin;
use App\Models\User;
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
$vendor = User::where('email', 'vendor-parity@example.test')->firstOrFail();
$store = $vendor->store;
$manager->mall->preference()->create(['review_offers' => true]);
$offer = $store->offers()->create(['reference' => 'OF-PARITY-OPERATIONS', 'mall_id' => $store->mall_id, 'store_id' => $store->id,
    'product_id' => $store->products()->where('price', '89.10')->value('id'), 'type' => 'percent', 'value' => '10.00',
    'starts_at' => now()->subHour(), 'ends_at' => now()->addDay(), 'creation_token' => Str::uuid(), 'request_hash' => str_repeat('a', 64)]);
if (($argv[1] ?? '') === 'catalog') {
    $offer->forceFill(['decision' => 'approved', 'reviewed_version' => 1])->save();
}
Auth::shouldUse('admin');
Auth::guard('admin')->setUser($manager);
$request = Request::create('/admin/dashboard');
$request->setUserResolver(fn () => $manager);
$data = app(AdminPageController::class)->index($request)->getOriginalContent()->getData()['adminData'];
Auth::guard('admin')->setUser(Admin::where('email', 'owner-parity@example.test')->firstOrFail());
echo json_encode(['manager' => $data, 'offer' => $offer->reference, 'offers' => [$offer->reference => $offer->fresh()->data()],
    'owner' => app(OwnerDataController::class)->snapshot()], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
