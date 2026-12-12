<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Mall;
use App\Models\Offer;
use App\Models\OperationEvent;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OfferController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('offer.manage');

        return response()->json(['offers' => $this->rows($request->user()->store_id)])->header('Cache-Control', 'no-store');
    }

    public function rows(int $storeId): object
    {
        return (object) Offer::where('store_id', $storeId)->with('product.store.mall.preference')->orderBy('id')->get()->mapWithKeys(fn ($o) => [$o->reference => $o->data()])->all();
    }

    public function store(Request $request)
    {
        return $this->save($request);
    }

    public function update(Request $request, string $offer)
    {
        return $this->save($request, $offer);
    }

    protected function save(Request $request, ?string $reference = null)
    {
        Gate::authorize('offer.manage');
        $data = $this->validated($request, $reference);
        $starts = Carbon::parse($data['start'])->utc();
        $ends = Carbon::parse($data['end'])->utc();
        [$offer, $replayed] = DB::transaction(function () use ($request, $data, $reference, $starts, $ends) {
            [$mall, $store, $actor] = $this->context($request);
            $current = $reference ? Offer::where('store_id', $store->id)->where('reference', $reference)->lockForUpdate()->firstOrFail() : null;
            $products = Product::withTrashed()->where('store_id', $store->id)->whereIn('id', array_filter([$data['productId'], $current?->product_id]))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $product = $products->get((int) $data['productId']);
            abort_unless($product && ! $product->trashed(), 404);
            $points = Order::cents((string) $data['value']);
            $hash = hash('sha256', json_encode([$actor->id, $product->id, $data['type'], $points, $starts->toISOString(), $ends->toISOString()], JSON_THROW_ON_ERROR));
            if (! $current) {
                $prior = $store->offers()->where('creation_token', $data['token'])->first();
                if ($prior) {
                    abort_unless(hash_equals($prior->request_hash, $hash), 409, 'مفتاح الحفظ مرتبط بعرض مختلف.');

                    return [$prior, true];
                }
            } else {
                abort_unless($current->version === (int) $data['version'], 409, 'تغيّر العرض. أعد فتحه قبل الحفظ.');
            }
            $record = $current ?? $store->offers()->make(['reference' => 'OF-'.Str::ulid(), 'mall_id' => $mall->id, 'creation_token' => $data['token'], 'request_hash' => $hash]);
            $record->fill(['product_id' => $product->id, 'type' => $data['type'], 'value' => $data['value'], 'starts_at' => $starts, 'ends_at' => $ends]);
            if ($record->amount(Order::cents($product->price)) < 1) {
                throw ValidationException::withMessages(['value' => 'يجب أن يبقى سعر القطعة بعد الخصم 0.01$ على الأقل.']);
            }
            if ($current) {
                if ($record->isDirty(['product_id', 'type', 'value', 'starts_at', 'ends_at'])) {
                    $record->requires_review = $record->requires_review || $record->decision !== null;
                    $record->decision = null;
                    $record->reason = '';
                    $record->content_version++;
                }
                $record->version++;
            }
            $record->save();
            foreach ($products as $changed) {
                $changed->version++;
                $changed->save();
            }
            OperationEvent::record('offer:'.$record->id.':'.$record->version, 'offer.changed', ['offer_id' => $record->id]);

            return [$record, false];
        }, 3);

        return response()->json(['offer' => $offer->fresh()->data(), 'offers' => $this->rows($request->user()->store_id), 'replayed' => $replayed,
            'message' => 'حُفظ العرض. يُطبق فقط ضمن فترته وسياسة اعتماد المول.'])->header('Cache-Control', 'no-store');
    }

    public function toggle(Request $request, string $offer)
    {
        Gate::authorize('offer.manage');
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'enabled' => ['required', 'boolean'], 'store_id' => ['prohibited'], 'decision' => ['prohibited']]);
        DB::transaction(function () use ($request, $offer, $data) {
            [$mall, $store] = $this->context($request);
            $record = Offer::where('store_id', $store->id)->where('reference', $offer)->lockForUpdate()->firstOrFail();
            if ($record->enabled === (bool) $data['enabled']) {
                return;
            }
            abort_unless($record->version === (int) $data['version'], 409, 'تغيّر العرض. أعد فتحه.');
            $product = Product::withTrashed()->where('store_id', $store->id)->whereKey($record->product_id)->lockForUpdate()->firstOrFail();
            abort_if($data['enabled'] && $product->trashed(), 409, 'المنتج محذوف.');
            $record->enabled = $data['enabled'];
            $record->version++;
            $record->save();
            $product->version++;
            $product->save();
            OperationEvent::record('offer:'.$record->id.':'.$record->version, 'offer.changed', ['offer_id' => $record->id]);
        }, 3);

        return response()->json(['offers' => $this->rows($request->user()->store_id), 'message' => 'حُفظت حالة العرض.'])->header('Cache-Control', 'no-store');
    }

    protected function context(Request $request): array
    {
        $mall = Mall::whereKey($request->user()->store->mall_id)->lockForUpdate()->firstOrFail();
        $actor = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
        $store = Store::where('mall_id', $mall->id)->whereKey($actor->store_id)->lockForUpdate()->firstOrFail();
        abort_unless($actor->canEnterPortal('vendor') && $actor->version === (int) $request->session()->get('nexora.vendor.version', 0) && $mall->status === 'active', 403);
        Gate::forUser($actor)->authorize('offer.manage');

        return [$mall, $store, $actor];
    }

    protected function validated(Request $request, ?string $reference): array
    {
        $date = ['required', 'date', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/D', 'after_or_equal:2000-01-01', 'before:2101-01-01'];

        return $request->validate(['productId' => ['required', 'integer', 'min:1'], 'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'regex:/^\d{1,7}(?:\.\d{1,2})?$/D', 'numeric', 'min:0.01', 'max:'.($request->input('type') === 'percent' ? '100' : '1000000')],
            'start' => $date, 'end' => [...$date, 'after:start'], 'version' => $reference ? ['required', 'integer', 'min:1'] : ['prohibited'],
            'token' => $reference ? ['prohibited'] : ['required', 'uuid'], 'mall_id' => ['prohibited'], 'store_id' => ['prohibited'],
            'decision' => ['prohibited'], 'enabled' => ['prohibited'], 'reviewed_version' => ['prohibited'], 'admin_id' => ['prohibited']]);
    }
}
