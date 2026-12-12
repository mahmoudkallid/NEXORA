<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Mall;
use App\Models\Order;
use App\Models\ShoppingCart;
use App\Models\Store;
use App\Models\VendorPayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class FinanceController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('report.view');

        return response()->json(['finance' => $this->data($request->user()->mall)])->header('Cache-Control', 'no-store');
    }

    public function data(Mall $mall): array
    {
        $stores = Store::withTrashed()->where('mall_id', $mall->id)->with(['mall.commissionRates', 'mall.contracts.revisions',
            'earnings.subOrder.order', 'payouts', 'subOrders.order'])->orderBy('id')->get();

        return ['wallets' => (object) $stores->mapWithKeys(fn ($store) => [(string) $store->id => $store->walletData()])->all()];
    }

    public function settings(Request $request)
    {
        Gate::authorize('contract.manage');
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'name' => ['required', 'string', 'max:100'],
            'contact' => ['nullable', 'string', 'max:180'], 'low' => ['required', 'integer', 'between:0,10000'],
            'review' => ['required', 'in:open,review'], 'alerts' => ['required', 'in:yes,no'],
            'rate' => ['required', 'regex:/^\d{1,3}(?:\.\d{1,2})?$/D', 'numeric', 'between:0,100'],
            'mall_id' => ['prohibited'], 'effective_at' => ['prohibited'], 'admin_id' => ['prohibited']]);
        DB::transaction(function () use ($request, $data) {
            [$mall, $actor] = $this->manager($request, 'contract.manage');
            abort_unless($mall->finance_version === (int) $data['version'], 409, 'تغيّرت الإعدادات أو العقود. حدّث الصفحة ثم أعد الحفظ.');
            $previous = $mall->commissionRates()->latest('id')->first()?->basis_points ?? config('finance.default_commission_basis_points');
            $points = Order::cents((string) $data['rate']);
            if ($previous !== $points) {
                $mall->commissionRates()->create(['basis_points' => $points, 'effective_at' => now(), 'admin_id' => $actor->id, 'actor_name' => $actor->name]);
            }
            $mall->preference()->updateOrCreate([], ['contact' => $data['contact'] ?? '', 'low_stock' => $data['low'],
                'review_offers' => $data['review'] === 'review', 'show_alerts' => $data['alerts'] === 'yes']);
            if ($mall->name !== $data['name']) {
                $mall->name = $data['name'];
                $mall->version++;
            }
            $mall->finance_version++;
            $mall->save();
        }, 3);

        return response()->json(['message' => 'حُفظت إعدادات المول والنسبة الافتراضية للطلبات الجديدة.'])->header('Cache-Control', 'no-store');
    }

    public function createPayout(Request $request)
    {
        Gate::authorize('report.view');
        Gate::authorize('wallet.settle');
        $wallets = $this->data($request->user()->mall)['wallets'];

        return response()->json(['html' => view('dashboard.pages.finance._payout-form', ['wallets' => $wallets, 'token' => (string) Str::uuid()])->render()])->header('Cache-Control', 'no-store');
    }

    public function payout(Request $request)
    {
        Gate::authorize('report.view');
        Gate::authorize('wallet.settle');
        $data = $this->validatedPayout($request);
        $reference = strtoupper($data['payment_reference']);
        [$payout, $replayed] = DB::transaction(function () use ($request, $data, $reference) {
            [$mall, $actor] = $this->manager($request, 'wallet.settle');
            Gate::forUser($actor)->authorize('report.view');
            $store = Store::withTrashed()->where('mall_id', $mall->id)->whereKey($data['store'])->lockForUpdate()->firstOrFail();
            $amount = Order::cents((string) $data['amount']);
            $hash = hash('sha256', json_encode([$actor->id, $store->id, $amount, $reference, $data['receiver_name']], JSON_THROW_ON_ERROR));
            $existing = VendorPayout::where('mall_id', $mall->id)->where('token', $data['token'])->first();
            if ($existing) {
                abort_unless(hash_equals($existing->request_hash, $hash), 409, 'مفتاح الصرف مرتبط بتسوية مختلفة.');

                return [$existing, true];
            }
            abort_unless($store->wallet_version === (int) $data['version'], 409, 'تغيّر رصيد المتجر. أعد فتح التسوية وراجع الرصيد.');
            abort_if(VendorPayout::where('mall_id', $mall->id)->where('payment_reference', $reference)->exists(), 409, 'مرجع الدفع مستخدم في تسوية سابقة.');
            $wallet = $store->walletData();
            abort_unless($amount > 0 && $amount <= Order::cents($wallet['available']), 422, 'المبلغ يتجاوز الرصيد المستحق المتاح.');
            $payout = VendorPayout::create(['reference' => 'PO-'.Str::ulid(), 'token' => $data['token'], 'request_hash' => $hash,
                'mall_id' => $mall->id, 'store_id' => $store->id, 'admin_id' => $actor->id, 'actor_name' => $actor->name,
                'amount' => ShoppingCart::decimal($amount), 'currency' => config('orders.currency'), 'receiver_name' => $data['receiver_name'],
                'payment_reference' => $reference, 'paid_at' => now()]);
            $store->wallet_version++;
            $store->save();

            return [$payout, false];
        }, 3);

        return response()->json(['payout' => $payout->data(), 'replayed' => $replayed,
            'message' => $replayed ? 'التسوية محفوظة مسبقًا؛ لم يخصم الرصيد ثانية.' : 'سُجّل صرف المستحقات نقدًا.'])->header('Cache-Control', 'no-store');
    }

    protected function manager(Request $request, string $ability): array
    {
        $mall = Mall::whereKey($request->user()->mall_id)->lockForUpdate()->firstOrFail();
        $actor = Admin::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
        abort_unless($mall->status === 'active' && $actor->mall_id === $mall->id && $actor->canEnterPortal('admin')
            && $actor->version === (int) $request->session()->get('nexora.admin.version', 0), 403);
        Gate::forUser($actor)->authorize($ability);

        return [$mall, $actor];
    }

    protected function validatedPayout(Request $request): array
    {
        return $request->validate(['store' => ['required', 'integer', 'min:1'], 'version' => ['required', 'integer', 'min:1'], 'token' => ['required', 'uuid'],
            'amount' => ['required', 'regex:/^\d{1,14}(?:\.\d{1,2})?$/D', 'numeric', 'min:0.01'],
            'receiver_name' => ['required', 'string', 'min:2', 'max:100'], 'payment_reference' => ['required', 'string', 'regex:/^[A-Za-z0-9][A-Za-z0-9._\/-]{2,79}$/D'],
            'confirmed' => ['required', 'accepted'], 'mall_id' => ['prohibited'], 'admin_id' => ['prohibited'], 'currency' => ['prohibited'],
            'paid_at' => ['prohibited'], 'net' => ['prohibited'], 'balance' => ['prohibited']]);
    }
}
