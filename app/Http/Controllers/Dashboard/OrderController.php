<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Admin;
use App\Models\Mall;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(['orders' => $this->rows($request)])->header('Cache-Control', 'no-store');
    }

    public function rows(Request $request): array
    {
        Gate::authorize('order.view');
        $mallId = $request->user()->mall_id ?? 0;

        return Order::whereHas('subOrders', fn ($query) => $query->where('mall_id', $mallId))
            ->whereDoesntHave('subOrders', fn ($query) => $query->where('mall_id', '<>', $mallId))
            ->with(['cashReceipt', 'subOrders' => fn ($query) => $query->where('mall_id', $mallId)->with('items')])
            ->latest('id')->get()->map(fn ($order) => $order->customerData(true))->all();
    }

    public function cancel(Request $request, string $order)
    {
        Gate::authorize('order.view');
        Gate::authorize('order.cancel');
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'min:3', 'max:1000'],
            'admin_id' => ['prohibited'], 'mall_id' => ['prohibited'], 'status' => ['prohibited'], 'refund' => ['prohibited']]);
        $replayed = DB::transaction(function () use ($request, $order, $data) {
            $mall = Mall::whereKey($request->user()->mall_id)->lockForUpdate()->firstOrFail();
            $actor = Admin::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($mall->status === 'active' && $actor->mall_id === $mall->id && $actor->canEnterPortal('admin')
                && $actor->version === (int) $request->session()->get('nexora.admin.version', 0), 403);
            Gate::forUser($actor)->authorize('order.view');
            $record = Order::where('reference', $order)->whereHas('subOrders', fn ($query) => $query->where('mall_id', $mall->id))
                ->whereDoesntHave('subOrders', fn ($query) => $query->where('mall_id', '<>', $mall->id))->lockForUpdate()->firstOrFail();
            $record->setRelation('subOrders', $record->subOrders()->orderBy('id')->lockForUpdate()->get());
            if (! $record->cancelled_at) {
                abort_unless($record->version === (int) $data['version'], 409, 'تغيّر الطلب. راجع حالته قبل الإلغاء.');
            }

            return $record->cancelFor($actor, $data['reason']);
        }, 3);

        return response()->json(['orders' => $this->rows($request), 'replayed' => $replayed,
            'message' => $replayed ? 'الطلب ملغى مسبقًا.' : 'أُلغي الطلب وأعيد المخزون مرة واحدة.'])->header('Cache-Control', 'no-store');
    }
}
