<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Mall;
use App\Models\Order;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;

class FulfillmentController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(['orders' => $this->rows($request)])->header('Cache-Control', 'no-store');
    }

    public function rows(Request $request): array
    {
        Gate::authorize('fulfillment.view');
        $mallId = $request->user()->mall_id ?? 0;

        return Order::whereHas('subOrders', fn ($query) => $query->where('mall_id', $mallId))
            ->whereDoesntHave('subOrders', fn ($query) => $query->where('mall_id', '<>', $mallId))
            ->with(['subOrders.items', 'subOrders.receipt', 'cashReceipt', 'events' => fn ($query) => $query->whereIn('action', ['assembled', 'pickup_ready', 'dispatched', 'delivered', 'cancelled'])])
            ->latest('id')->get()->map(fn ($order) => $this->data($order, Gate::allows('order.deliver')))->all();
    }

    // Only the issuing vendor creates the nonce. Officers read an existing card on demand.
    public function collectionCode(Request $request, string $order, string $branch)
    {
        Gate::authorize('fulfillment.view');
        Gate::authorize('suborder.scan');
        $code = DB::transaction(function () use ($request, $order, $branch) {
            $officer = $this->officer($request, 'suborder.scan');
            $record = $this->lockedOrder($officer, $order);
            $part = $record->subOrders->firstWhere('reference', $branch);
            abort_unless($part, 404);
            abort_unless(! $record->cancelled_at && $record->status < 4 && $part->status === 3 && ! $part->receipt,
                409, 'الفرع غير متاح للاستلام أو تم استلامه مسبقًا.');
            abort_unless($part->collection_nonce, 409, 'لم يصدر التاجر بطاقة التجميع لهذا الفرع بعد.');

            return 'NXCOL1.'.Crypt::encryptString(json_encode([
                'v' => 1, 'sub' => $part->id, 'order' => $record->id, 'mall' => $officer->mall_id,
                'store' => $part->store_id, 'nonce' => $part->collection_nonce,
            ], JSON_THROW_ON_ERROR));
        }, 3);

        return response()->json(['code' => $code])->header('Cache-Control', 'no-store, private');
    }

    public function scan(Request $request, string $order)
    {
        Gate::authorize('fulfillment.view');
        Gate::authorize('suborder.scan');
        $data = $request->validate([
            'code' => ['required', 'string', 'max:2000'], 'version' => ['required', 'integer', 'min:1'],
            'mall_id' => ['prohibited'], 'store_id' => ['prohibited'], 'admin_id' => ['prohibited'],
            'sub_order_id' => ['prohibited'], 'status' => ['prohibited'],
        ]);
        $proof = $this->proof($data['code']);
        $replayed = DB::transaction(function () use ($request, $order, $data, $proof) {
            $officer = $this->officer($request);
            $record = $this->lockedOrder($officer, $order);
            abort_if($record->cancelled_at, 409, 'هذا الطلب ملغى.');
            $subOrders = $record->subOrders;
            $branch = $subOrders->firstWhere('id', $proof['sub']);
            abort_unless($branch && $proof['order'] === $record->id && $proof['mall'] === $officer->mall_id
                && $proof['store'] === $branch->store_id && $branch->collection_nonce
                && hash_equals($branch->collection_nonce, $proof['nonce']), 422, 'الرمز غير مطابق لفرع هذا الطلب والمول.');
            if ($branch->receipt) {
                return true; // A lost reply or another scanner cannot record receipt twice.
            }
            abort_unless($record->version === (int) $data['version'], 409, 'تغيّر الطلب. راجع حالة الفروع ثم امسح مجددًا.');
            abort_unless($branch->status === 3 && $record->status < 4, 409, 'الفرع غير جاهز للاستلام أو اكتمل تجميعه.');
            $branch->receipt()->create(['admin_id' => $officer->id, 'officer_name' => $officer->name,
                'method' => 'qr', 'received_at' => now()]);
            $branch->version++;
            $branch->save();
            $record->version++;
            $record->save();
            $record->events()->create(['sub_order_id' => $branch->id, 'admin_id' => $officer->id,
                'actor_name' => $officer->name, 'action' => 'received', 'from_status' => 3, 'to_status' => 3]);

            $this->recordNoticeEvent($request, $record);
            return false;
        }, 3);

        return response()->json(['orders' => $this->rows($request), 'replayed' => $replayed,
            'message' => $replayed ? 'سبق استلام هذا الفرع؛ لم تسجل عملية ثانية.' : 'تم استلام الفرع في مركز التجميع.'])
            ->header('Cache-Control', 'no-store');
    }

    public function assemble(Request $request, string $order)
    {
        Gate::authorize('fulfillment.view');
        Gate::authorize('order.assemble');
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'],
            'mall_id' => ['prohibited'], 'admin_id' => ['prohibited'], 'status' => ['prohibited'], 'payment_status' => ['prohibited']]);
        $replayed = DB::transaction(function () use ($request, $order, $data) {
            $officer = $this->officer($request);
            $record = $this->lockedOrder($officer, $order);
            abort_if($record->cancelled_at, 409, 'هذا الطلب ملغى.');
            if ($record->assembled_at) {
                return true;
            }
            abort_unless($record->version === (int) $data['version'], 409, 'تغيّر الطلب. راجع جميع الفروع قبل التأكيد.');
            abort_unless($record->status === 3 && $record->subOrders->isNotEmpty()
                && $record->subOrders->every(fn ($branch) => $branch->status === 3 && $branch->receipt),
                409, 'يجب تجهيز جميع الفروع ومسح رموز استلامها قبل إكمال الطرد.');
            foreach ($record->subOrders as $branch) {
                $branch->status = 4;
                $branch->version++;
                $branch->save();
            }
            $record->status = 4;
            $record->version++;
            $record->assembled_at = now();
            $record->save();
            $record->events()->create(['admin_id' => $officer->id, 'actor_name' => $officer->name,
                'action' => 'assembled', 'from_status' => 3, 'to_status' => 4]);

            $this->recordNoticeEvent($request, $record);
            return false;
        }, 3);

        return response()->json(['orders' => $this->rows($request), 'replayed' => $replayed,
            'message' => $replayed ? 'الطرد مكتمل مسبقًا؛ لم تسجل عملية ثانية.' : 'اكتمل تجميع الطرد.'])
            ->header('Cache-Control', 'no-store');
    }

    public function handoff(Request $request, string $order)
    {
        Gate::authorize('fulfillment.view');
        Gate::authorize('order.deliver');
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'action' => ['required', 'in:pickup,dispatch'],
            'admin_id' => ['prohibited'], 'mall_id' => ['prohibited'], 'status' => ['prohibited'], 'method' => ['prohibited']]);
        $replayed = DB::transaction(function () use ($request, $order, $data) {
            $actor = $this->officer($request, 'order.deliver');
            $record = $this->lockedOrder($actor, $order);
            abort_if($record->cancelled_at, 409, 'هذا الطلب ملغى.');
            abort_unless($data['action'] === ($record->method === 'pickup' ? 'pickup' : 'dispatch'), 422, 'الإجراء لا يطابق طريقة استلام الطلب.');
            if ($record->handoff_at && in_array($record->status, [5, 6], true)) {
                return true;
            }
            abort_unless($record->version === (int) $data['version'], 409, 'تغيّر الطلب. راجع حالته قبل المتابعة.');
            abort_unless($record->status === 4 && $record->assembled_at && $record->payment_status === 'unpaid'
                && $record->subOrders->isNotEmpty() && $record->subOrders->every(fn ($branch) => $branch->status === 4 && $branch->receipt),
                409, 'يجب إكمال تجميع جميع الفروع قبل الجاهزية أو التوصيل.');
            foreach ($record->subOrders as $branch) {
                $branch->status = 5;$branch->version++;$branch->save();
            }
            $record->status = 5;$record->version++;$record->handoff_at = now();$record->save();
            $record->events()->create(['admin_id' => $actor->id, 'actor_name' => $actor->name,
                'action' => $data['action'] === 'pickup' ? 'pickup_ready' : 'dispatched', 'from_status' => 4, 'to_status' => 5]);

            $this->recordNoticeEvent($request, $record);
            return false;
        }, 3);

        return response()->json(['orders' => $this->rows($request), 'replayed' => $replayed,
            'message' => $replayed ? 'حُفظت هذه الخطوة مسبقًا؛ لم تسجل ثانية.' : 'حُدّثت حالة الاستلام أو التوصيل.'])->header('Cache-Control', 'no-store');
    }

    public function deliver(Request $request, string $order)
    {
        Gate::authorize('fulfillment.view');
        Gate::authorize('order.deliver');
        $data = $this->validatedDelivery($request);
        $replayed = DB::transaction(function () use ($request, $order, $data) {
            $actor = $this->officer($request, 'order.deliver');
            $record = $this->lockedOrder($actor, $order);
            abort_if($record->cancelled_at, 409, 'هذا الطلب ملغى.');
            $amount = Order::cents((string) $data['cash_received']);
            abort_unless($amount === Order::cents($record->total), 422, 'المبلغ المحصّل يجب أن يطابق إجمالي الطلب المحفوظ.');
            $receipt = $record->cashReceipt()->first();
            if ($record->status === 6 && $record->delivered_at && $record->payment_status === 'paid' && $receipt) {
                abort_unless($receipt->receiver_name === $data['receiver_name'] && Order::cents($receipt->amount) === $amount,
                    409, 'الطلب مسلّم بإيصال سابق مختلف؛ لم تسجل دفعة جديدة.');

                return true;
            }
            abort_unless($record->version === (int) $data['version'], 409, 'تغيّر الطلب. راجع الحالة والمبلغ قبل التأكيد.');
            abort_unless($record->status === 5 && $record->handoff_at && $record->assembled_at && ! $receipt
                && $record->payment_status === 'unpaid' && $record->payment_method === 'cash_on_delivery'
                && $record->subOrders->isNotEmpty() && $record->subOrders->every(fn ($branch) => $branch->status === 5 && $branch->receipt),
                409, 'الطلب غير جاهز للتسليم أو بياناته لا تطابق مرحلة التحصيل.');
            $record->settleReservations(false);
            $cashReceipt = $record->cashReceipt()->create(['reference' => 'RC-'.Str::ulid(), 'admin_id' => $actor->id,
                'officer_name' => $actor->name, 'receiver_name' => $data['receiver_name'], 'amount' => $record->total,
                'currency' => $record->currency, 'payment_method' => $record->payment_method, 'collected_at' => now()]);
            foreach ($record->subOrders as $branch) {
                $branch->status = 6;$branch->version++;$branch->save();
            }
            $record->status = 6;$record->version++;$record->payment_status = 'paid';$record->delivered_at = now();$record->save();
            foreach ($record->subOrders as $branch) {
                $branch->setRelation('order', $record);
                \App\Models\VendorEarning::post($branch, $cashReceipt);
            }
            $record->events()->create(['admin_id' => $actor->id, 'actor_name' => $actor->name,
                'action' => 'delivered', 'from_status' => 5, 'to_status' => 6]);

            $this->recordNoticeEvent($request, $record);
            return false;
        }, 3);

        return response()->json(['orders' => $this->rows($request), 'replayed' => $replayed,
            'message' => $replayed ? 'التسليم والتحصيل محفوظان مسبقًا؛ لم تتكرر الدفعة.' : 'تم التسليم وتسجيل التحصيل النقدي.'])->header('Cache-Control', 'no-store');
    }

    protected function recordNoticeEvent(Request $request, Order $order): void
    {
        $kind = match (true) {
            $request->routeIs('fulfillment.scan') => 'received',
            $request->routeIs('fulfillment.assemble') => 'assembled',
            $request->routeIs('fulfillment.handoff') => $order->method === 'pickup' ? 'pickup' : 'dispatch',
            default => 'delivered',
        };
        \App\Models\OperationEvent::record('order:'.$order->id.':'.$order->version, 'order.'.$kind, ['order_id' => $order->id]);
    }

    protected function validatedDelivery(Request $request): array
    {
        return $request->validate([
            'version' => ['required', 'integer', 'min:1'], 'receiver_name' => ['required', 'string', 'min:2', 'max:100'],
            'cash_received' => ['required', 'regex:/^\d{1,14}(?:\.\d{1,2})?$/D'], 'confirmed' => ['required', 'accepted'],
            'admin_id' => ['prohibited'], 'mall_id' => ['prohibited'], 'payment_status' => ['prohibited'],
            'status' => ['prohibited'], 'total' => ['prohibited'], 'currency' => ['prohibited'], 'payment_method' => ['prohibited'],
        ]);
    }

    protected function officer(Request $request, ?string $ability = null): Admin
    {
        $mall = Mall::whereKey($request->user()->mall_id)->lockForUpdate()->firstOrFail();
        $actor = Admin::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
        abort_unless($mall->status === 'active' && $actor->mall_id === $mall->id && $actor->canEnterPortal('fulfillment')
            && $actor->version === (int) $request->session()->get('nexora.fulfillment.version', 0), 403, 'تغيّر الحساب أو المول. أعد تسجيل الدخول.');
        // Recheck fresh role decisions after the shared mall/account locks.
        Gate::forUser($actor)->authorize('fulfillment.view');
        Gate::forUser($actor)->authorize($ability ?? ($request->routeIs('fulfillment.scan') ? 'suborder.scan' : 'order.assemble'));

        return $actor;
    }

    protected function lockedOrder(Admin $officer, string $reference): Order
    {
        $order = Order::where('reference', $reference)
            ->whereHas('subOrders', fn ($query) => $query->where('mall_id', $officer->mall_id))
            ->whereDoesntHave('subOrders', fn ($query) => $query->where('mall_id', '<>', $officer->mall_id))
            ->lockForUpdate()->firstOrFail();
        $order->setRelation('subOrders', $order->subOrders()->orderBy('id')->lockForUpdate()->with('receipt')->get());

        return $order;
    }

    protected function proof(string $code): array
    {
        try {
            $proof = str_starts_with(trim($code), 'NXCOL1.')
                ? json_decode(Crypt::decryptString(substr(trim($code), 7)), true, 32, JSON_THROW_ON_ERROR) : null;
        } catch (DecryptException|JsonException) {
            $proof = null;
        }
        if (! is_array($proof) || ($proof['v'] ?? null) !== 1 || ! is_string($proof['nonce'] ?? null)
            || strlen($proof['nonce']) !== 64 || collect(['sub', 'order', 'mall', 'store'])->contains(fn ($key) => ! is_int($proof[$key] ?? null))) {
            throw ValidationException::withMessages(['code' => 'رمز التجميع غير موثق. انسخ QR الصادر من حساب التاجر؛ رقم الفرع أو JSON التجريبي لا يكفي.']);
        }

        return $proof;
    }

    protected function data(Order $order, bool $canDeliver = false): array
    {
        // Contact details are exposed only for eligible handoff orders to actors allowed to deliver.
        return [
            'id' => $order->reference, 'version' => $order->version, 'createdAt' => $order->created_at->toISOString(),
            'status' => $order->status, 'method' => $order->method, 'total' => $order->total,
            'cancelled' => (bool) $order->cancelled_at, 'paymentStatus' => $order->payment_status,
            'payment' => $canDeliver && $order->status === 6 ? $order->cashReceipt?->data() : null,
            'subOrders' => $order->subOrders->map(fn ($branch) => [
                'id' => $branch->reference, 'parentId' => $order->reference, 'storeId' => (string) $branch->store_id,
                'storeName' => $branch->store_name, 'status' => $branch->status,
                'collectionCodeReady' => ! $order->cancelled_at && $order->status < 4 && $branch->status === 3
                    && ! $branch->receipt && (bool) $branch->collection_nonce,
                'items' => $branch->items->map(fn ($item) => ['name' => $item->name, 'colorName' => $item->color_name,
                    'size' => $item->size, 'quantity' => $item->quantity])->all(),
            ])->all(),
            'fulfillment' => ['version' => 1,
                'scans' => $order->subOrders->filter->receipt->sortBy(fn ($branch) => $branch->receipt->id)->map(fn ($branch) => [
                    'id' => $branch->reference, 'store' => (string) $branch->store_id,
                    'at' => $branch->receipt->received_at->toISOString(), 'officer' => $branch->receipt->officer_name,
                ])->values()->all(),
                'events' => $order->events->map(fn ($event) => ['type' => ['assembled' => 'pack', 'pickup_ready' => 'pickup', 'dispatched' => 'dispatch', 'delivered' => 'deliver', 'cancelled' => 'cancel'][$event->action], 'at' => $event->created_at->toISOString(),
                    'officer' => $event->actor_name])->all(),
            ],
        ] + ($canDeliver && in_array($order->status, [4, 5, 6], true) && ! $order->cancelled_at ? [
            'customer' => ['name' => $order->customer_name, 'phone' => $order->customer_phone,
                'city' => $order->customer_city, 'area' => $order->customer_area, 'address' => $order->customer_address ?? ''],
        ] : []);
    }
}
