<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Mall;
use App\Models\Order;
use App\Models\PlatformPreference;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use App\Models\Category;

class OwnerDataController extends Controller
{
    public function index()
    {
        Gate::authorize('platform.view');

        return response()->json(['snapshot' => $this->snapshot()])->header('Cache-Control', 'no-store');
    }

    public function snapshot(): array
    {
        Gate::authorize('platform.view');
        $preferences = PlatformPreference::current();
        $malls = Gate::allows('mall.view') ? Mall::withTrashed()->orderBy('name')->get()->map->ownerData()->all() : [];
        $customers = Gate::allows('customer.manage') ? $this->customers() : [];
        $stores = Gate::allows('platform.report') ? Store::withTrashed()->with(['mall' => fn ($q) => $q->withTrashed()])->orderBy('id')->get()->map(fn ($store) => [
            'id' => (string) $store->id, 'name' => $store->name, 'mallId' => $store->mall->slug,
            'adminState' => $store->trashed() ? 'archived' : ($store->status === 'active' ? 'active' : ($store->pending_approval ? 'pending' : 'paused')),
        ])->all() : [];
        $orders = Gate::allows('platform.report') ? Order::with(['subOrders.mall' => fn ($q) => $q->withTrashed()])->latest('id')->get()->map(fn ($order) => [
            'id' => $order->reference, 'owner' => Gate::allows('customer.manage') ? (string) $order->user_id : '', 'createdAt' => $order->created_at->toISOString(),
            'status' => $order->status, 'cancelled' => (bool) $order->cancelled_at, 'total' => $order->total,
            'mallId' => $order->subOrders->first()?->mall?->slug ?? '', 'subOrders' => $order->subOrders->map(fn ($branch) => [
                'id' => $branch->reference, 'storeId' => (string) $branch->store_id, 'status' => $branch->status,
            ])->all(),
        ])->all() : [];

$categories = Gate::allows('platform.configure')
    ? Category::withTrashed()
        ->orderBy('sort_order')
        ->orderBy('id')
        ->get()
        ->map(fn ($category) => [
            'id' => $category->id,
            'code' => $category->code,
            'name' => $category->name,
            'sortOrder' => $category->sort_order,
            'isVisible' => $category->is_visible,
            'archived' => $category->trashed(),
            'hasImage' => (bool) $category->image_path,
        ])->all()
    : [];

        return ['d' => ['version' => 1, 'revision' => $preferences->version, 'malls' => new \stdClass, 'customers' => new \stdClass, 'settings' => $preferences->data()],
            'malls' => $malls, 'customers' => $customers, 'stores' => $stores, 'orders' => $orders, 'categories' => $categories];
    }

    public function customers(): array
    {
        return User::withTrashed()->whereHas('roles', fn ($q) => $q->where('name', 'customer'))
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', '<>', 'customer'))->orderBy('id')->get()->map(fn ($customer) => $this->customerData($customer))->all();
    }

    public function customerData(User $customer): array
    {
        return ['id' => (string) $customer->id, 'name' => $customer->name, 'email' => $customer->email, 'version' => (int) $customer->version,
            'state' => $customer->trashed() ? 'archived' : ($customer->status === 'active' ? 'active' : 'blocked'), 'createdAt' => $customer->created_at->toISOString()];
    }
}
