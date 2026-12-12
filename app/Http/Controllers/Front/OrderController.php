<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return response()->json($this->pageData($request))->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, string $order)
    {
        Gate::authorize('customer.orders');
        $record = Order::accessibleTo($request->user())->with(['subOrders.items', 'cashReceipt'])->where('reference', $order)->firstOrFail();

        return response()->json(['order' => $record->customerData()])->header('Cache-Control', 'no-store');
    }

    public function recover(Request $request, string $token)
    {
        Gate::authorize('customer.orders');
        $record = Order::accessibleTo($request->user())->with(['subOrders.items', 'cashReceipt'])->where('checkout_token', $token)->firstOrFail();

        return response()->json(['order' => $record->customerData()])->header('Cache-Control', 'no-store');
    }

    public function photo(Request $request, int $item, string $extension)
    {
        Gate::authorize('customer.orders');
        $record = OrderItem::whereHas('subOrder.order', fn ($order) => $order->accessibleTo($request->user()))->findOrFail($item);
        abort_unless($record->image_path && $extension === pathinfo($record->image_path, PATHINFO_EXTENSION)
            && Storage::disk('local')->exists($record->image_path), 404);

        return response()->file(Storage::disk('local')->path($record->image_path), [
            'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
        ])->setPrivate();
    }

    public function pageData(Request $request): array
    {
        Gate::authorize('customer.orders');
        $data = $request->validate(['id' => ['nullable', 'string', 'max:40'], 'page' => ['nullable', 'integer', 'min:1']]);
        $query = Order::accessibleTo($request->user())->with(['subOrders.items', 'cashReceipt']);
        if ($reference = $data['id'] ?? null) {
            return ['orders' => [$query->where('reference', $reference)->firstOrFail()->customerData()], 'pagination' => null];
        }
        $orders = $query->latest('id')->paginate(20)->withPath(route('customer.orders', [], false));

        return [
            'orders' => $orders->getCollection()->map->customerData()->all(),
            'pagination' => ['next' => $orders->nextPageUrl(), 'previous' => $orders->previousPageUrl(), 'total' => $orders->total()],
        ];
    }
}
