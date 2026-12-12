<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\CommissionRate;
use App\Models\Mall;
use App\Models\OperationEvent;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShoppingCart;
use App\Models\Store;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use JsonException;

class CheckoutController extends Controller
{
    public function quote(Request $request)
    {
        Gate::authorize('checkout.create');
        $data = $request->validate([
            'context' => ['required', 'string', 'size:64'], 'version' => ['required', 'integer', 'min:0'],
            'mall_id' => ['nullable', 'integer', 'min:1'], 'method' => ['required', Rule::in(['pickup', 'delivery'])],
            'user_id' => ['prohibited'], 'price' => ['prohibited'], 'total' => ['prohibited'], 'delivery_fee' => ['prohibited'],
        ]);
        $result = DB::transaction(function () use ($request, $data) {
            $cart = ShoppingCart::forRequest($request);
            abort_unless($cart->user_id === $request->user()->id, 403);
            $products = $this->lockedProducts($cart);
            $cart->reconcile($products);
            if (! hash_equals($cart->context(), $data['context']) || $cart->version !== (int) $data['version']) {
                return null;
            }
            $review = $this->review($cart, $products, $data['mall_id'] ?? null, $data['method']);
            $proof = [
                'user' => $request->user()->id, 'context' => $cart->context(), 'version' => $cart->version,
                'mall' => $review['mallId'], 'method' => $data['method'], 'hash' => $review['hash'],
                'expires' => now()->timestamp + config('orders.quote_lifetime_seconds'),
            ];

            return collect($review)->except(['rows', 'hash'])->all() + [
                'token' => Crypt::encryptString(json_encode($proof, JSON_THROW_ON_ERROR)), 'expiresAt' => $proof['expires'],
            ];
        }, 3);

        return response()->json($result ? ['quote' => $result] : [
            'message' => 'تغيّرت السلة أو الكميات المتاحة. راجع اختياراتك ثم اطلب المراجعة مجددًا.',
            'state' => ShoppingCart::stateFor($request),
        ], $result ? 200 : 409)->header('Cache-Control', 'no-store');
    }

    public function store(Request $request)
    {
        Gate::authorize('checkout.create');
        $data = $this->validated($request);
        $proof = $this->proof($data['quote'], $request);
        abort_unless($proof['method'] === $data['method'], 409, 'تغيّرت طريقة الاستلام. أعد مراجعة الطلب.');
        $hash = hash('sha256', json_encode([
            $proof['hash'], $proof['mall'], collect($data)->except(['quote', 'token'])->all(),
        ], JSON_THROW_ON_ERROR));
        [$order, $created] = DB::transaction(function () use ($request, $data, $proof, $hash) {
            $cart = ShoppingCart::forRequest($request);
            abort_unless($cart->user_id === $request->user()->id, 403);
            $existing = Order::accessibleTo($request->user())->where('checkout_token', $data['token'])->first();
            if ($existing) {
                abort_unless(hash_equals($existing->request_hash, $hash), 409, 'هذا التأكيد مرتبط بطلب سابق مختلف. افتح عملية شراء جديدة.');

                return [$existing, false];
            }
            abort_if($proof['expires'] < now()->timestamp, 409, 'انتهت مهلة المراجعة. راجع السعر والكميات ثم أكد مجددًا.');
            abort_unless(hash_equals($proof['context'], $cart->context()) && $proof['version'] === $cart->version,
                409, 'تغيّرت السلة. راجعها قبل تأكيد الطلب.');
            $products = $this->lockedProducts($cart);
            $review = $this->review($cart, $products, $proof['mall'], $data['method']);
            abort_unless(hash_equals($proof['hash'], $review['hash']), 409, 'تغيّرت الأسعار أو المخزون أو رسوم التوصيل. راجع الطلب قبل التأكيد.');
            $order = $request->user()->orders()->create([
                'reference' => 'NX-'.Str::ulid(), 'checkout_token' => $data['token'], 'request_hash' => $hash,
                'currency' => config('orders.currency'), 'method' => $data['method'], 'payment_method' => config('orders.payment_method'),
                'customer_name' => $data['name'], 'customer_phone' => $data['phone'],
                'customer_city' => $data['city'], 'customer_area' => $data['area'],
                'customer_address' => $data['method'] === 'delivery' ? $data['address'] : null, 'notes' => $data['notes'] ?? null,
                'items_total' => $review['itemsTotal'], 'delivery_fee' => $review['delivery'], 'total' => $review['total'],
            ]);
            $order->forceFill(['discount_total' => $review['discount']])->save();
            foreach ($review['rows']->groupBy(fn ($row) => $row['product']->store_id) as $rows) {
                $store = $rows->first()['product']->store;
                $subOrder = $order->subOrders()->create([
                    'reference' => $order->reference.'-'.($order->subOrders()->count() + 1),
                    'mall_id' => $store->mall_id, 'store_id' => $store->id, 'mall_name' => $store->mall->getTranslation('name'),
                    'store_name' => $store->getTranslation('name'), 'floor_name' => $store->floor?->name, 'unit' => $store->unit,
                    'items_total' => ShoppingCart::decimal($rows->sum('cents')),
                ]);
                $commission = CommissionRate::snapshotFor($store, $order->created_at);
                $subOrder->forceFill(['commission_basis_points' => $commission['basis_points'],
                    'commission_source' => $commission['source'], 'commission_captured_at' => $order->created_at,
                    'discount_total' => ShoppingCart::decimal($rows->sum(fn ($row) => ($row['pricing']['base'] - $row['pricing']['cents']) * $row['item']->quantity))])->save();
                foreach ($rows as $row) {
                    $product = $row['product'];
                    $variant = $row['variant'];
                    $item = $row['item'];
                    $color = $variant?->color_id ? $product->colors->firstWhere('id', $variant->color_id) : null;
                    $subOrder->items()->create([
                        'product_id' => $product->id, 'product_variant_id' => $variant?->id,
                        'name' => $product->getTranslation('name'), 'category' => $product->getTranslation('category'),
                        'color_key' => $color?->public_key, 'color_name' => $color?->name, 'size' => $variant?->size ?: null,
                        'image_path' => $product->image_path,
                        'image_category' => array_key_exists($store->category ?? '', Store::CATEGORIES) ? $store->category : 'fashion',
                        'unit_price' => ShoppingCart::decimal($row['pricing']['cents']), 'base_unit_price' => $product->price, 'offer_reference' => $row['pricing']['offer'], 'quantity' => $item->quantity, 'line_total' => ShoppingCart::decimal($row['cents']),
                    ]);
                    $product->stock -= $item->quantity;
                    $product->reserved_stock += $item->quantity;
                    if ($variant) {
                        $variant->stock -= $item->quantity;
                        $variant->reserved_stock += $item->quantity;
                        $variant->save();
                    }
                    $item->delete();
                }
            }
            foreach ($review['rows']->pluck('product')->unique('id') as $product) {
                $product->version++;
                $product->save();
            }
            $order->events()->create(['user_id' => $request->user()->id, 'action' => 'created', 'to_status' => 0]);
            OperationEvent::record('order:'.$order->id.':created', 'order.created', ['order_id' => $order->id]);
            $cart->bump();

            return [$order, true];
        }, 3);

        return response()->json([
            'order' => $order->load('subOrders.items', 'cashReceipt')->customerData(),
            'state' => ShoppingCart::stateFor($request), 'replayed' => ! $created,
        ], $created ? 201 : 200)->header('Cache-Control', 'no-store');
    }

    protected function lockedProducts(ShoppingCart $cart)
    {
        // Shared order: customer/cart, then malls, stores, products, variants by ID.
        $ids = $cart->items()->pluck('product_id');
        $storeIds = Product::withTrashed()->whereIn('id', $ids)->pluck('store_id');
        $mallIds = Store::withTrashed()->whereIn('id', $storeIds)->pluck('mall_id');
        $malls = Mall::withTrashed()->whereIn('id', $mallIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $stores = Store::withTrashed()->whereIn('id', $storeIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $products = Product::withTrashed()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $variants = ProductVariant::whereIn('product_id', $ids)->where('active', true)->orderBy('id')->lockForUpdate()->get()->groupBy('product_id');
        foreach ($stores as $store) {
            $store->setRelation('mall', $malls->get($store->mall_id));
        }
        foreach ($products as $product) {
            $product->setRelation('store', $stores->get($product->store_id));
            $product->setRelation('variants', $variants->get($product->id, collect()));
            $product->load('colors');
        }

        return $products->filter(fn ($p) => ! $p->trashed() && $p->status === 'active'
            && $p->store && ! $p->store->trashed() && $p->store->status === 'active' && ! $p->store->pending_approval
            && $p->store->mall && ! $p->store->mall->trashed() && $p->store->mall->status === 'active');
    }

    protected function review(ShoppingCart $cart, $products, ?int $mallId, string $method): array
    {
        $mallIds = $products->pluck('store.mall_id')->unique()->values();
        if ($mallId === null && $mallIds->count() === 1) {
            $mallId = $mallIds->first();
        }
        if (! $mallId || ! $mallIds->contains($mallId)) {
            throw ValidationException::withMessages(['mall_id' => 'اختر مولًا من سلتك لإتمام طلب متاجره.']);
        }
        $rows = collect();
        $groups = [];
        $pricedAt = now();
        foreach ($cart->items()->orderBy('id')->get() as $item) {
            $product = $products->get($item->product_id);
            if (! $product) {
                throw ValidationException::withMessages(['cart' => 'أحد منتجات السلة لم يعد متاحًا. راجع السلة قبل التأكيد.']);
            }
            if ($product->store->mall_id !== $mallId) {
                continue;
            }
            $variant = $product->variants->firstWhere('id', $item->product_variant_id);
            if (($item->product_variant_id && ! $variant) || (! $item->product_variant_id && $product->variants->isNotEmpty())
                || $item->quantity > ($variant?->stock ?? $product->stock)) {
                throw ValidationException::withMessages(['stock' => 'تغيّرت كمية أحد الخيارات. راجع السلة قبل التأكيد.']);
            }
            $pricing = $product->pricingAt($pricedAt);
            $cents = $pricing['cents'] * $item->quantity;
            $rows->push(compact('item', 'product', 'variant', 'cents', 'pricing'));
            $store = $product->store;
            $groups[$store->id] ??= ['storeId' => (string) $store->id, 'storeName' => $store->getTranslation('name'),
                'mallId' => (string) $store->mall_id, 'mallName' => $store->mall->getTranslation('name'), 'items' => [], 'cents' => 0, 'discount' => 0];
            $color = $variant?->color_id ? $product->colors->firstWhere('id', $variant->color_id) : null;
            $groups[$store->id]['items'][] = [
                'productId' => (string) $product->id, 'storeId' => (string) $store->id, 'key' => (string) $item->id,
                'name' => $product->getTranslation('name'), 'price' => ShoppingCart::decimal($pricing['cents']), 'quantity' => $item->quantity,
                'image' => $product->publicData()['image'], 'colorName' => $color?->name, 'size' => $variant?->size ?: null,
            ];
            $groups[$store->id]['cents'] += $cents;
            $groups[$store->id]['discount'] += ($pricing['base'] - $pricing['cents']) * $item->quantity;
        }
        if ($rows->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'لا توجد منتجات متاحة من هذا المول في السلة.']);
        }
        foreach ($rows->groupBy(fn ($row) => $row['product']->id) as $sameProduct) {
            if ($sameProduct->sum(fn ($row) => $row['item']->quantity) > $sameProduct->first()['product']->stock) {
                throw ValidationException::withMessages(['stock' => 'إجمالي الكمية المطلوبة يتجاوز المتاح من المنتج.']);
            }
        }
        $mall = $rows->first()['product']->store->mall;
        $fee = Order::cents($method === 'pickup' ? config('orders.pickup_fee') : ($mall->delivery_fee ?? config('orders.default_delivery_fee')));
        $fingerprint = $rows->map(fn ($r) => [$r['item']->id, $r['product']->id, $r['product']->version,
            $r['product']->store->version, $r['variant']?->id, $r['item']->quantity, $r['product']->price, $r['pricing'],
            app()->getLocale() === 'en' ? (int) $r['product']->translation_version : 0,
            app()->getLocale() === 'en' ? (int) $r['product']->store->translation_version : 0])->all();
        $hash = hash('sha256', json_encode([$mall->id, $mall->version, $method, $fee, config('orders.payment_method'),
            config('orders.currency'), app()->getLocale(), app()->getLocale() === 'en' ? (int) $mall->translation_version : 0, $fingerprint], JSON_THROW_ON_ERROR));
        $total = $rows->sum('cents');

        return [
            'mallId' => (int) $mallId, 'mallName' => $mall->getTranslation('name'), 'method' => $method,
            'currency' => config('orders.currency'), 'paymentMethod' => config('orders.payment_method'),
            'itemsTotal' => ShoppingCart::decimal($total), 'delivery' => ShoppingCart::decimal($fee),
            'discount' => ShoppingCart::decimal(array_sum(array_column($groups, 'discount'))), 'total' => ShoppingCart::decimal($total + $fee),
            'groups' => collect($groups)->map(fn ($group) => collect($group)->except('cents', 'discount')->all()
                + ['total' => ShoppingCart::decimal($group['cents']), 'discount' => ShoppingCart::decimal($group['discount'])])->values()->all(),
            'rows' => $rows, 'hash' => $hash,
        ];
    }

    protected function proof(string $encrypted, Request $request): array
    {
        try {
            $proof = json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            $proof = null;
        }
        if (! is_array($proof) || ($proof['user'] ?? null) !== $request->user()->id
            || ! is_string($proof['context'] ?? null) || ! is_int($proof['version'] ?? null)
            || ! is_int($proof['mall'] ?? null) || ! is_int($proof['expires'] ?? null)
            || ! is_string($proof['hash'] ?? null) || ! in_array($proof['method'] ?? null, ['pickup', 'delivery'], true)) {
            throw ValidationException::withMessages(['quote' => 'مراجعة الطلب غير صالحة لهذا الحساب. أعد المراجعة.']);
        }

        return $proof;
    }

    protected function validated(Request $request): array
    {
        if (is_string($request->input('phone'))) {
            $phone = strtr($request->input('phone'), array_combine(
                preg_split('//u', '٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY), str_split('01234567890123456789')));
            $request->merge(['phone' => preg_replace('/[\s()\-]/u', '', $phone)]);
        }

        $data = $request->validate([
            'quote' => ['required', 'string', 'max:6000'], 'token' => ['required', 'uuid'],
            'method' => ['required', Rule::in(['pickup', 'delivery'])],
            'name' => ['required', 'string', 'max:100', 'regex:/^\S+(?:\s+\S+)+$/u'],
            'phone' => ['required', 'regex:/^\+?[0-9]{7,15}$/D'],
            'city' => ['required', 'string', 'max:100'], 'area' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'required_if:method,delivery', 'string', 'min:4', 'max:300'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'user_id' => ['prohibited'], 'store_id' => ['prohibited'], 'items' => ['prohibited'],
            'price' => ['prohibited'], 'total' => ['prohibited'], 'delivery_fee' => ['prohibited'],
            'payment_status' => ['prohibited'], 'status' => ['prohibited'],
        ]);
        $data['address'] = $data['method'] === 'delivery' ? $data['address'] : null;
        $data['notes'] ??= null;

        return $data;
    }
}
