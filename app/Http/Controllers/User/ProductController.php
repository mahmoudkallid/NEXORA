<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Mall;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use JsonException;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('product.view');
        $filters = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', Rule::in(['active', 'paused'])],
        ]);
        $query = Product::accessibleTo($request->user())->with(['store', 'colors', 'variants']);
        if ($name = $filters['name'] ?? null) {
            $query->where('name', 'like', '%'.$name.'%');
        }
        if ($status = $filters['state'] ?? null) {
            $query->where('status', $status === 'active' ? 'active' : 'inactive');
        }

        return response()->json($query->latest('id')->paginate(10)->through(fn ($product) => $product->vendorData()))
            ->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, int $product)
    {
        Gate::authorize('product.view');

        return response()->json(['product' => $this->product($request, $product)->vendorData()])
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $request)
    {
        Gate::authorize('product.create');

        return $this->save($request, new Product);
    }

    public function update(Request $request, int $product)
    {
        Gate::authorize('product.update');

        return $this->save($request, $this->product($request, $product));
    }

    public function updateStock(Request $request, int $product)
    {
        Gate::authorize('product.update');
        $record = $this->product($request, $product);
        $this->decode($request, ['quantities']);
        $data = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'stock' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'quantities' => ['sometimes', 'array', 'max:300'],
            'quantities.*' => ['required', 'integer', 'min:0', 'max:100000'],
            'store_id' => ['prohibited'], 'product_id' => ['prohibited'],
        ]);
        $record = DB::transaction(function () use ($request, $record, $data) {
            $this->lockedStore($request);
            $record = $this->lockedProduct($request, $record->id, $data['version']);
            $variants = $record->variants()->lockForUpdate()->get();
            if ($variants->isEmpty()) {
                if (! array_key_exists('stock', $data) || array_key_exists('quantities', $data)) {
                    throw ValidationException::withMessages(['stock' => 'أرسل كمية المنتج دون خيارات إضافية.']);
                }
                $quantity = (int) $data['stock'];
            } else {
                $keys = $variants->pluck('variant_key')->all();
                $provided = array_keys($data['quantities'] ?? []);
                if (array_key_exists('stock', $data) || array_diff($keys, $provided) || array_diff($provided, $keys)) {
                    throw ValidationException::withMessages(['quantities' => 'أرسل كمية كل لون ومقاس بالضبط. أعد فتح نافذة المخزون.']);
                }
                $quantity = array_sum($data['quantities']);
                if ($quantity > 100000) {
                    throw ValidationException::withMessages(['quantities' => 'الحد الأقصى لإجمالي مخزون المنتج هو 100000 قطعة.']);
                }
                foreach ($variants as $variant) {
                    $variant->update(['stock' => $data['quantities'][$variant->variant_key]]);
                }
            }
            $record->stock = $quantity;
            $record->version++;
            $record->save();

            return $record;
        });

        return response()->json(['product' => $record->vendorData()]);
    }

    public function destroy(Request $request, int $product)
    {
        Gate::authorize('product.delete');
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        DB::transaction(function () use ($request, $product, $data) {
            $this->lockedStore($request);
            $record = $this->lockedProduct($request, $product, $data['version']);
            $record->version++;
            $record->save();
            $record->delete();
        });

        return response()->json(['message' => 'تم حذف المنتج.']);
    }

    public function image(Request $request, int $product)
    {
        Gate::authorize('product.view');
        $record = $this->product($request, $product);
        abort_unless($record->image_path && Storage::disk('local')->exists($record->image_path), 404);

        return response()->file(Storage::disk('local')->path($record->image_path), [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
        ]);
    }

    protected function validated(Request $request, ?Product $product = null): array
    {
        $this->decode($request, ['colors', 'sizes']);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:1500'],
            'price' => ['required', 'regex:/^\d{1,7}(?:\.\d{1,2})?$/D', 'numeric', 'min:0.01', 'max:1000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'state' => ['required', Rule::in(['active', 'paused'])],
            'colors' => ['present', 'array', 'max:15', 'list'],
            'colors.*' => ['required', 'array:id,name,hex'],
            'colors.*.id' => ['nullable', 'string', 'max:50', 'regex:/^c-[a-f0-9-]{36}$/D', 'distinct'],
            'colors.*.name' => ['required', 'string', 'max:50', 'regex:/^[^|,،\r\n]+$/u'],
            'colors.*.hex' => ['required', 'regex:/^#[a-fA-F0-9]{6}$/D'],
            'sizes' => ['present', 'array', 'max:20', 'list'],
            'sizes.*' => ['required', 'string', 'max:50', 'regex:/^[^|,،\r\n]+$/u'],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:7812', 'dimensions:min_width=1,min_height=1,max_width=6000,max_height=6000'],
            'version' => [$product ? 'required' : 'prohibited', 'integer', 'min:1'],
            'id' => ['prohibited'], 'store_id' => ['prohibited'], 'image_path' => ['prohibited'],
            'status' => ['prohibited'], 'variantStock' => ['prohibited'],
        ], [
            'price.regex' => 'أدخل سعرًا موجبًا بدقة منزلتين عشريتين على الأكثر.',
            'photo.image' => 'اختر صورة صالحة للمنتج.',
            'photo.mimes' => 'اختر صورة PNG أو JPEG أو WebP فقط.',
            'photo.max' => 'حجم الصورة أكبر من الحد المسموح (نحو 8 ميغابايت).',
        ]);
        $data['colors'] = array_map(fn ($color) => array_replace($color, ['name' => trim($color['name'])]), $data['colors']);
        $data['sizes'] = array_map('trim', $data['sizes']);
        foreach (['colors' => array_column($data['colors'], 'name'), 'sizes' => $data['sizes']] as $field => $names) {
            $normalized = array_map(fn ($name) => Str::lower($name), $names);
            if (in_array('', $normalized, true) || count(array_unique($normalized)) !== count($normalized) || mb_strlen(implode('، ', $names)) > 250) {
                throw ValidationException::withMessages([$field => 'أدخل أسماء مختلفة غير فارغة، وبطول إجمالي لا يتجاوز 250 محرفًا.']);
            }
        }

        return $data;
    }

    protected function decode(Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            if (is_string($request->input($field))) {
                try {
                    $request->merge([$field => json_decode($request->input($field), true, 32, JSON_THROW_ON_ERROR)]);
                } catch (JsonException $exception) {
                    throw ValidationException::withMessages([$field => 'تعذّر قراءة الخيارات. أعد فتح النموذج.']);
                }
            }
        }
    }

    protected function save(Request $request, Product $product)
    {
        $creating = ! $product->exists;
        $data = $this->validated($request, $creating ? null : $product);
        $newImage = null;
        $oldImage = null;
        try {
            $product = DB::transaction(function () use ($request, $product, $data, $creating, &$newImage, &$oldImage) {
                $store = $this->lockedStore($request);
                if (! $creating) {
                    $product = $this->lockedProduct($request, $product->id, $data['version']);
                } else {
                    $product->store()->associate($store);
                }
                $product->fill(collect($data)->only(['name', 'category', 'description', 'price'])->all());
                $product->status = $data['state'] === 'active' ? 'active' : 'inactive';
                $oldImage = $product->image_path;
                if ($request->hasFile('photo')) {
                    $newImage = $request->file('photo')->store('product-images', 'local');
                    abort_unless($newImage, 500, 'تعذّر حفظ صورة المنتج. أعد المحاولة.');
                    $product->image_path = $newImage;
                }
                $product->save();
                $product->syncOptions($data['colors'], $data['sizes'], (int) $data['stock']);
                $product->version = $creating ? 1 : $product->version + 1;
                $product->save();

                return $product;
            });
        } catch (Throwable $exception) {
            if ($newImage) {
                Storage::disk('local')->delete($newImage);
            }
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['colors' => 'تكرر أحد الألوان. حدّث الصفحة واختر أسماء مختلفة.']);
            }
            throw $exception;
        }
        if ($oldImage && $oldImage !== $product->image_path && ! OrderItem::where('image_path', $oldImage)->exists()) {
            Storage::disk('local')->delete($oldImage);
        }

        return response()->json(['product' => $product->load(['colors', 'variants'])->vendorData()], $creating ? 201 : 200);
    }

    protected function product(Request $request, int $id): Product
    {
        return Product::accessibleTo($request->user())->with('store')->findOrFail($id);
    }

    protected function lockedProduct(Request $request, int $id, int $version): Product
    {
        $product = Product::accessibleTo($request->user())->lockForUpdate()->findOrFail($id);
        abort_unless($product->version === $version, 409, 'تغير المنتج أو مخزونه في جلسة أخرى. أعد فتح النموذج بعد تحديث الصفحة.');

        return $product;
    }

    protected function lockedStore(Request $request): Store
    {
        $store = $request->user()->store;
        abort_unless($store, 403);
        $mall = Mall::lockForUpdate()->findOrFail($store->mall_id);
        $store = $mall->stores()->lockForUpdate()->findOrFail($store->id);
        abort_unless($mall->status === 'active' && $store->status === 'active', 403, 'المتجر أو المول موقوف.');

        return $store;
    }
}
