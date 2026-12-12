<?php

namespace App\Models;

use App\Models\Concerns\TranslatesContent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Product extends Model
{
    use SoftDeletes;
    use TranslatesContent;

    protected $fillable = ['name', 'category', 'description', 'price', 'status'];

    protected $attributes = ['stock' => 0, 'sizes' => '[]', 'version' => 1, 'status' => 'active'];

    protected $hidden = ['image_path'];

    protected $with = ['offers', 'contentTranslations'];

    public function offers()
    {
        return $this->hasMany(Offer::class)->orderBy('id');
    }

    public function pricingAt(?CarbonInterface $at = null): array
    {
        return Offer::pricing($this, $at);
    }

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'stock' => 'integer', 'reserved_stock' => 'integer', 'sizes' => 'array', 'version' => 'integer'];
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function colors()
    {
        return $this->hasMany(ProductColor::class)->where('active', true)->orderBy('position');
    }

    public function allColors()
    {
        return $this->hasMany(ProductColor::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class)->where('active', true)->orderBy('id');
    }

    public function allVariants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function scopeAccessibleTo($query, User $actor)
    {
        return $query->where('store_id', $actor->store_id ?? 0);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'active')->whereHas('store', fn ($store) => $store->published());
    }

    // Keep discovery totals and the offers page on the same effective-price rules.
    public function scopeDiscounted($query, ?CarbonInterface $at = null)
    {
        $at ??= now();
        $ids = [];
        (clone $query)->without('contentTranslations')->with('store.mall.preference')
            ->whereHas('offers', fn ($offers) => $offers->where('enabled', true)
                ->where('starts_at', '<=', $at)->where('ends_at', '>', $at))
            ->chunkById(200, function ($products) use (&$ids, $at) {
                foreach ($products as $product) {
                    $price = $product->pricingAt($at);
                    if ($price['cents'] < $price['base']) {
                        $ids[] = $product->id;
                    }
                }
            });

        return $query->whereIn('id', $ids);
    }

    public function publicData(): array
    {
        $pricing = $this->pricingAt();
        $onSale = $pricing['cents'] < $pricing['base'];
        $category = array_key_exists($this->store->category ?? '', Store::CATEGORIES) ? $this->store->category : 'fashion';
        $image = $this->image_path
            ? route('catalog.photo', [
                'product' => $this->id, 'version' => $this->version,
                'extension' => pathinfo($this->image_path, PATHINFO_EXTENSION),
            ], false)
            : '/assets/category-'.$category.'.jpg';

        return [
            'id' => (string) $this->id, 'storeId' => (string) $this->store_id,
            'mallId' => (string) $this->store->mall_id, 'name' => $this->getTranslation('name'),
            'category' => $this->getTranslation('category'), 'description' => $this->getTranslation('description') ?? '',
            'price' => ShoppingCart::decimal($pricing['cents']), 'currency' => 'USD', 'stock' => $this->stock,
            'colors' => $this->colors->map(fn ($color) => [
                'id' => $color->public_key, 'name' => $color->name, 'hex' => $color->hex,
            ])->all(),
            'sizes' => $this->sizes ?? [], 'sizeLabel' => 'المقاس',
            'variantStock' => (object) $this->variants->pluck('stock', 'variant_key')->all(),
            'image' => $image, 'gallery' => [['src' => $image, 'label' => $this->getTranslation('name')]],
            'details' => array_values(array_filter([$this->getTranslation('description')])),
            'createdAt' => $this->created_at?->toISOString() ?? '',
            'state' => 'active', 'isDemo' => false, 'oldPrice' => $onSale ? $this->price : null,
            'onSale' => $onSale, 'discount' => $onSale ? (int) round(100 * (1 - $pricing['cents'] / $pricing['base'])) : 0, 'badge' => $onSale ? 'عرض' : '',
        ];
    }

    // Called inside the controller transaction after the mall, store and product locks.
    public function syncOptions(array $colors, array $sizes, int $quantity): void
    {
        $previous = $this->variants()->get()->keyBy('variant_key');
        if ($previous->isNotEmpty() && $quantity !== $this->stock) {
            throw ValidationException::withMessages(['stock' => 'عدّل كميات الألوان والمقاسات من «ضبط الكمية» في قسم المخزون.']);
        }
        $known = $this->allColors()->get();
        $chosen = [];
        foreach ($colors as $position => $data) {
            $color = ! empty($data['id']) ? $known->firstWhere('public_key', $data['id'])
                : $known->first(fn ($color) => Str::lower($color->name) === Str::lower($data['name']));
            if (! empty($data['id']) && ! $color) {
                throw ValidationException::withMessages(['colors' => 'أحد الألوان لا يخص هذا المنتج. أعد فتح النموذج.']);
            }
            $color ??= $this->allColors()->make(['public_key' => 'c-'.Str::uuid()]);
            $color->fill(['name' => $data['name'], 'hex' => $data['hex'], 'position' => $position, 'active' => true])->save();
            $chosen[] = $color;
        }
        $keys = [];
        if ($chosen || $sizes) {
            foreach ($chosen ?: [null] as $color) {
                foreach ($sizes ?: [''] as $size) {
                    $keys[($color?->public_key ?? '').'|'.$size] = ['color_id' => $color?->id, 'size' => $size];
                }
            }
        }
        foreach ($previous as $key => $variant) {
            if (! array_key_exists($key, $keys) && $variant->reserved_stock > 0) {
                throw ValidationException::withMessages(['colors' => 'لا يمكن إزالة خيار مرتبط بكميات محجوزة لطلبات قائمة.']);
            }
            if (! array_key_exists($key, $keys) && $variant->stock > 0) {
                throw ValidationException::withMessages(['colors' => 'صفّر مخزون الخيار من «ضبط الكمية» قبل إزالة لونه أو مقاسه.']);
            }
        }
        $this->allColors()->whereNotIn('id', collect($chosen)->pluck('id'))->update(['active' => false]);
        $this->allVariants()->update(['active' => false]);
        $number = count($keys);
        $index = 0;
        foreach ($keys as $key => $attributes) {
            // A new option starts at zero; existing per-option quantities are never silently reset.
            $stock = $previous->isNotEmpty() ? ($previous->get($key)?->stock ?? 0)
                : intdiv($quantity, $number) + ($index < $quantity % $number ? 1 : 0);
            $this->allVariants()->updateOrCreate(['variant_key' => $key], $attributes + ['stock' => $stock, 'active' => true]);
            $index++;
        }
        $this->sizes = $sizes;
        $this->stock = $number ? $this->variants()->sum('stock') : $quantity;
    }

    public function vendorData(): array
    {
        $pricing = $this->pricingAt();
        $onSale = $pricing['cents'] < $pricing['base'];
        $this->loadMissing(['colors', 'variants']);
        $image = $this->image_path ? route('user.products.image', ['product' => $this->id, 'v' => $this->version], false)
            : '../assets/category-'.(array_key_exists($this->store->category ?? '', Store::CATEGORIES) ? $this->store->category : 'fashion').'.jpg';

        return [
            'id' => (string) $this->id, 'storeId' => (string) $this->store_id, 'version' => $this->version,
            'name' => $this->name, 'category' => $this->category, 'description' => $this->description ?? '',
            'price' => ShoppingCart::decimal($pricing['cents']), 'basePrice' => $this->price, 'stock' => $this->stock,
            'state' => $this->status === 'active' ? 'active' : 'paused', 'image' => $image,
            'colors' => $this->colors->map(fn ($color) => ['id' => $color->public_key, 'name' => $color->name, 'hex' => $color->hex])->all(),
            'sizes' => $this->sizes ?? [], 'variantStock' => (object) $this->variants->pluck('stock', 'variant_key')->all(),
            'currency' => 'USD', 'isDemo' => false, 'oldPrice' => $onSale ? $this->price : null, 'onSale' => $onSale,
        ];
    }
}
