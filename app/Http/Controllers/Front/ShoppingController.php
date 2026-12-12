<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ShoppingCart;
use App\Models\ShoppingImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShoppingController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(['state' => ShoppingCart::stateFor($request)])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, [
            'product_id' => ['required', 'integer', 'min:1'],
            'color' => ['nullable', 'string', 'max:50'], 'size' => ['nullable', 'string', 'max:50'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        return $this->mutate($request, $data, function ($cart) use ($data) {
            $product = Product::published()->with(['colors', 'variants'])->findOrFail($data['product_id']);
            $variant = ShoppingCart::selection($product, $data['color'] ?? null, $data['size'] ?? null);
            $cart->addProduct($product, $variant, $data['quantity']);

            return true;
        }, 'أُضيف المنتج إلى السلة.', $data['product_id']);
    }

    public function update(Request $request, int $item)
    {
        $data = $this->validated($request, ['quantity' => ['required', 'integer', 'min:1', 'max:100000']]);

        return $this->mutate($request, $data, function ($cart) use ($data, $item) {
            $row = $cart->items()->findOrFail($item);
            $product = Product::published()->with(['colors', 'variants'])->findOrFail($row->product_id);
            $variant = $product->variants->firstWhere('id', $row->product_variant_id);
            $available = $variant?->stock ?? $product->stock;
            if ($data['quantity'] > $available) {
                throw ValidationException::withMessages(['quantity' => 'الكمية المطلوبة تتجاوز المخزون المتاح حاليًا.']);
            }
            if ($row->quantity === $data['quantity']) {
                return false;
            }
            $row->update(['quantity' => $data['quantity']]);

            return true;
        }, 'تم تحديث الكمية.');
    }

    public function destroy(Request $request, int $item)
    {
        $data = $this->validated($request);

        return $this->mutate($request, $data, function ($cart) use ($item) {
            $cart->items()->findOrFail($item)->delete();

            return true;
        }, 'أُزيل المنتج من السلة.');
    }

    public function clear(Request $request)
    {
        $data = $this->validated($request);

        return $this->mutate($request, $data, fn ($cart) => $cart->items()->delete() > 0, 'أُفرغت السلة.');
    }

    public function favorite(Request $request, int $product)
    {
        $data = $this->validated($request);
        $save = $request->isMethod('PUT');

        return $this->mutate($request, $data, function ($cart) use ($product, $save) {
            if (! $save) {
                return $cart->favorites()->where('product_id', $product)->delete() > 0;
            }
            Product::published()->findOrFail($product);
            if ($cart->favorites()->where('product_id', $product)->exists()) {
                return false;
            }
            if ($cart->favorites()->count() >= ShoppingCart::LIMIT) {
                throw ValidationException::withMessages(['favorite' => 'وصلت المفضلة إلى الحد الأقصى للمنتجات المحفوظة.']);
            }
            $cart->favorites()->create(['product_id' => $product]);

            return true;
        }, $save ? 'حُفظ المنتج في المفضلة.' : 'أُزيل المنتج من المفضلة.', $product);
    }

    public function import(Request $request)
    {
        $data = $this->validated($request, [
            'token' => ['required', 'uuid'], 'items' => ['present', 'array', 'max:300', 'list'],
            'items.*' => ['required', 'array:product_id,color,size,quantity'],
            'items.*.product_id' => ['required', 'integer', 'min:1'],
            'items.*.color' => ['nullable', 'string', 'max:50'], 'items.*.size' => ['nullable', 'string', 'max:50'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'favorites' => ['present', 'array', 'max:300', 'list'], 'favorites.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        return $this->mutate($request, $data, function ($cart) use ($data) {
            $hash = hash('sha256', json_encode([$data['items'], $data['favorites']], JSON_THROW_ON_ERROR));
            // Unique token makes reloads, retries and account changes non-duplicating.
            $receipt = ShoppingImport::firstOrCreate(['token' => $data['token']], [
                'shopping_cart_id' => $cart->id, 'payload_hash' => $hash,
            ]);
            abort_unless(hash_equals($receipt->payload_hash, $hash), 409, 'تغيرت اختيارات النقل السابقة. أعد تحميل الصفحة.');
            if (! $receipt->wasRecentlyCreated) {
                return false;
            }
            $ids = collect($data['items'])->pluck('product_id')->merge($data['favorites'])->unique();
            $products = Product::published()->with(['colors', 'variants'])->whereIn('id', $ids)->get()->keyBy('id');
            foreach ($data['items'] as $item) {
                $product = $products->get($item['product_id']);
                if (! $product) {
                    continue;
                }
                try {
                    $variant = ShoppingCart::selection($product, $item['color'] ?? null, $item['size'] ?? null);
                } catch (ValidationException) {
                    continue;
                }
                $cart->addProduct($product, $variant, $item['quantity'], true);
            }
            foreach ($data['favorites'] as $id) {
                if ($products->has($id) && $cart->favorites()->count() < ShoppingCart::LIMIT) {
                    $cart->favorites()->firstOrCreate(['product_id' => $id]);
                }
            }

            return true;
        }, 'حُفظت اختياراتك السابقة ضمن الكميات المتاحة.');
    }

    protected function validated(Request $request, array $rules = []): array
    {
        $data = $request->validate($rules + [
            'context' => ['required', 'string', 'size:64'], 'version' => ['required', 'integer', 'min:0'],
            'user_id' => ['prohibited'], 'cart_id' => ['prohibited'], 'shopping_cart_id' => ['prohibited'],
            'visitor_key' => ['prohibited'], 'owner' => ['prohibited'], 'store_id' => ['prohibited'],
            'price' => ['prohibited'], 'total' => ['prohibited'], 'product_variant_id' => ['prohibited'],
        ]);
        if (isset($data['quantity'])) {
            $data['quantity'] = (int) $data['quantity'];
        }

        return $data;
    }

    protected function mutate(Request $request, array $data, callable $action, string $message, ?int $extraProduct = null)
    {
        return DB::transaction(function () use ($request, $data, $action, $message, $extraProduct) {
            $cart = ShoppingCart::forRequest($request);
            $notices = $cart->reconcile();
            if (! hash_equals($cart->context(), $data['context']) || $cart->version !== (int) $data['version']) {
                return response()->json([
                    'message' => 'تغيّرت السلة أو جلسة الحساب. راجع الاختيارات المحدّثة ثم أعد المحاولة.',
                    'state' => $cart->snapshot($notices, $extraProduct),
                ], 409)->header('Cache-Control', 'no-store');
            }
            if ($action($cart)) {
                $cart->bump();
            }

            return response()->json(['message' => $message, 'state' => $cart->snapshot($notices, $extraProduct)])
                ->header('Cache-Control', 'no-store');
        }, 3);
    }
}
