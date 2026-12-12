<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Mall;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Store;
use App\Models\SubOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SubOrderController extends Controller
{
    public function collectionCode(Request $request, string $subOrder)
    {
        Gate::authorize('suborder.view');
        Gate::authorize('suborder.prepare');
        $record = SubOrder::accessibleTo($request->user())->where('reference', $subOrder)->firstOrFail();
        $proof = DB::transaction(function () use ($request, $record) {
            $mall = Mall::whereKey($record->mall_id)->lockForUpdate()->firstOrFail();
            $store = Store::whereKey($record->store_id)->where('mall_id', $mall->id)->lockForUpdate()->firstOrFail();
            $actor = $request->user()->fresh();
            abort_unless($mall->status === 'active' && $store->status === 'active' && ! $store->pending_approval
                && $actor->canEnterPortal('vendor') && $actor->store_id === $store->id
                && $actor->version === (int) $request->session()->get('nexora.vendor.version', 0), 403);
            Gate::forUser($actor)->authorize('suborder.prepare');
            $order = Order::whereKey($record->order_id)->lockForUpdate()->firstOrFail();
            $branch = $order->subOrders()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            abort_unless($order->status < 4 && $branch->status === 3 && ! $branch->receipt()->exists(),
                409, 'يصدر الرمز لفرع جاهز لم يُستلم بعد.');
            if (! $branch->collection_nonce) {
                $branch->collection_nonce = Str::random(64);
                $branch->version++;
                $branch->save();
            }

            \App\Models\OperationEvent::record('collection-code:'.$branch->id, 'collection.ready', ['sub_order_id' => $branch->id]);

            return ['v' => 1, 'sub' => $branch->id, 'order' => $order->id, 'mall' => $mall->id,
                'store' => $store->id, 'nonce' => $branch->collection_nonce];
        }, 3);

        return response()->json(['code' => 'NXCOL1.'.Crypt::encryptString(json_encode($proof, JSON_THROW_ON_ERROR))])
            ->header('Cache-Control', 'no-store, private');
    }

    public function index(Request $request)
    {
        Gate::authorize('suborder.view');

        return response()->json(['orders' => $this->rows($request)])->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, string $subOrder)
    {
        Gate::authorize('suborder.view');
        $record = SubOrder::accessibleTo($request->user())->with(['order', 'items'])->where('reference', $subOrder)->firstOrFail();

        return response()->json(['order' => $record->vendorData()])->header('Cache-Control', 'no-store');
    }

    public function advance(Request $request, string $subOrder)
    {
        Gate::authorize('suborder.view');
        Gate::authorize('suborder.prepare');
        $data = $request->validate([
            'version' => ['required', 'integer', 'min:1'], 'next' => ['required', 'integer', 'between:1,3'],
            'store_id' => ['prohibited'], 'order_id' => ['prohibited'], 'status' => ['prohibited'], 'total' => ['prohibited'],
        ]);
        $record = SubOrder::accessibleTo($request->user())->where('reference', $subOrder)->firstOrFail();
        DB::transaction(function () use ($request, $record, $data) {
            $mall = Mall::whereKey($record->mall_id)->lockForUpdate()->firstOrFail();
            $store = Store::whereKey($record->store_id)->where('mall_id', $mall->id)->lockForUpdate()->firstOrFail();
            abort_unless($mall->status === 'active' && $store->status === 'active', 403);
            $order = Order::whereKey($record->order_id)->lockForUpdate()->firstOrFail();
            $siblings = $order->subOrders()->orderBy('id')->lockForUpdate()->get();
            $current = $siblings->firstWhere('id', $record->id);
            abort_unless($current->version === (int) $data['version'] && $current->status < 3
                && $order->status < 4 && (int) $data['next'] === $current->status + 1,
                409, 'تغيّرت حالة الطلب أو لا يسمح بهذا الانتقال. حدّث التفاصيل.');
            $previous = $current->status;
            $current->status++;
            $current->version++;
            $column = [1 => 'preparing_at', 2 => 'prepared_at', 3 => 'ready_at'][$current->status];
            $current->$column = now();
            $current->save();
            $status = (int) $siblings->min('status');
            if ($status !== $order->status) {
                $order->status = $status;
                $order->version++;
                $order->save();
            }
            $order->events()->create([
                'sub_order_id' => $current->id, 'user_id' => $request->user()->id,
                'action' => [1 => 'preparing', 2 => 'prepared', 3 => 'ready'][$current->status],
                'from_status' => $previous, 'to_status' => $current->status,
            ]);
            \App\Models\OperationEvent::record('sub:'.$current->id.':'.$current->version, $order->status === 3 ? 'order.ready' : 'order.preparing', ['order_id' => $order->id]);
        }, 3);

        return response()->json(['orders' => $this->rows($request)])->header('Cache-Control', 'no-store');
    }

    public function photo(Request $request, int $item, string $extension)
    {
        Gate::authorize('suborder.view');
        $record = OrderItem::whereHas('subOrder', fn ($subOrder) => $subOrder->accessibleTo($request->user()))->findOrFail($item);
        abort_unless($record->image_path && $extension === pathinfo($record->image_path, PATHINFO_EXTENSION)
            && Storage::disk('local')->exists($record->image_path), 404);

        return response()->file(Storage::disk('local')->path($record->image_path), [
            'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
        ])->setPrivate();
    }

    protected function rows(Request $request): array
    {
        return SubOrder::accessibleTo($request->user())->with(['order', 'items'])->latest('id')->get()->map->vendorData()->all();
    }
}
