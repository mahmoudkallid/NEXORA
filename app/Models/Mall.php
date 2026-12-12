<?php

namespace App\Models;

use App\Models\Concerns\TranslatesContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mall extends Model
{
    use SoftDeletes;
    use TranslatesContent;

    public const COVERS = ['mall-hero.jpg', 'mall-statistics-atrium.jpg', 'mall-discovery.jpg', 'about-nexora-mall-art.jpg'];

    protected $with = ['contentTranslations'];

    protected $fillable = ['name', 'slug', 'city', 'description', 'status'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'finance_version' => 'integer', 'delivery_fee' => 'decimal:2'];
    }

    public function ownerData(): array
    {
        return [
            'id' => $this->slug,
            'recordId' => $this->id,
            'name' => $this->name,
            'city' => $this->city,
            'description' => $this->description ?? '',
            'image' => $this->cover_path
                ? route('owner.malls.cover', ['mall' => $this->id, 'v' => $this->version], false)
                : $this->cover,
            'uploadedCover' => (bool) $this->cover_path,
            'state' => $this->trashed() ? 'archived' : ($this->status === 'active' ? 'active' : 'paused'),
            'createdAt' => $this->created_at?->toISOString(),
            'version' => $this->version,
        ];
    }

    public function stores()
    {
        return $this->hasMany(Store::class);
    }

    public function commissionRates()
    {
        return $this->hasMany(CommissionRate::class)->orderBy('id');
    }

    public function contracts()
    {
        return $this->hasMany(StoreContract::class)->orderBy('id');
    }

    public function preference()
    {
        return $this->hasOne(MallPreference::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'active');
    }

    public function publicData(): array
    {
        return [
            'id' => (string) $this->id, 'name' => $this->getTranslation('name'), 'city' => $this->getTranslation('city'),
            'deliveryFee' => $this->delivery_fee ?? config('orders.default_delivery_fee'),
            'description' => $this->getTranslation('description') ?? '',
            'url' => route('catalog.mall', ['mall' => $this->id], false),
            'image' => $this->cover_path
                ? route('catalog.cover', ['mall' => $this->id, 'v' => $this->version], false)
                : '/assets/'.(in_array($this->cover, self::COVERS, true) ? $this->cover : self::COVERS[0]),
        ];
    }

    // Explicit storefront data only: never serialize accounts or private file paths.
    public static function catalogData(?self $selected = null, ?array $productIds = null, ?int $storeId = null, bool $preview = false): array
    {
        $malls = self::published()->orderBy('id')->get();
        $stores = Store::published()->with(['mall', 'floor', 'preference'])
            ->when($selected, fn ($q) => $q->where('mall_id', $selected->id))
            ->when($storeId, fn ($q) => $q->whereKey($storeId))
            ->when($productIds !== null && ! $selected, fn ($q) => $q->whereHas('products', fn ($p) => $p->whereIn('id', $productIds)))
            ->orderBy('id')->when($preview, fn ($q) => $q->limit(8))->get();
        $products = Product::published()->with(['store.mall.preference', 'colors', 'variants'])
            ->when($selected, fn ($q) => $q->whereHas('store', fn ($s) => $s->where('mall_id', $selected->id)))
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->when($productIds !== null, fn ($q) => $q->whereIn('id', $productIds))
            ->latest('id')->when($preview, fn ($q) => $q->limit(24))->get();
        $productData = $products->map(fn ($product) => $product->publicData());
        $storeData = $stores->map(function ($store) use ($productData) {
            return $store->publicData() + ['products' => $productData->where('storeId', (string) $store->id)
                ->take(4)->map(fn ($product) => [
                    'id' => $product['id'], 'name' => $product['name'], 'image' => $product['image'],
                    'note' => $product['stock'] ? 'متوفر' : 'نفد المخزون',
                ])->values()->all()];
        });
        $offers = $productData->filter(fn ($product) => $product['onSale']
            && (! $selected || $product['mallId'] === (string) $selected->id))->map(fn ($product) => [
                'id' => 'product-'.$product['id'], 'productId' => $product['id'], 'storeId' => $product['storeId'],
                'title' => $product['name'], 'description' => $product['oldPrice'].' USD → '.$product['price'].' USD',
                'percent' => min(99.99, round(100 * (1 - Order::cents($product['price']) / Order::cents($product['oldPrice'])), 2)),
                'image' => $product['image'], 'label' => 'السعر الحالي للمنتج', 'featured' => true,
            ])->values()->all();

        return [
            'totals' => $preview ? ['stores' => Store::published()->count(), 'products' => Product::published()->count(), 'offers' => Product::published()->discounted()->count(), 'categories' => Store::published()->distinct()->count('category')] : null,
            'isDemo' => false, 'malls' => $malls->map(fn ($mall) => $mall->publicData())->all(),
            'mall' => $selected?->publicData(),
            
'categories' => \App\Models\Category::visible()
    ->get()
    ->map(fn ($category) => [
        'id' => $category->code,
        'name' => $category->getTranslation('name'),
        'icon' => [
            'fashion' => 'bag',
            'electronics' => 'device',
            'beauty' => 'spark',
            'food' => 'cup',
            'home' => 'home',
            'kids' => 'smile',
        ][$category->code] ?? 'bag',
        'image' => $category->image_path
            ? route('owner.categories.photo', $category)
            : '/assets/category-'.$category->code.'.jpg',
    ])
    ->all(),

            'floors' => $selected ? $selected->floors()->orderBy('id')->get()->map(fn ($floor) => [
                'id' => (string) $floor->id, 'name' => $floor->getTranslation('name'), 'short' => $floor->getTranslation('name'),
            ])->all() : [],
            'stores' => $storeData->all(), 'products' => $productData->all(), 'offers' => $offers,
            'serverTime' => now()->toISOString(), 'nextPricingAt' => $products->flatMap(fn ($product) => $product->offers->filter(fn ($offer) => $offer->enabled && $offer->eligible($product->store->mall)))->flatMap(fn ($offer) => [$offer->starts_at, $offer->ends_at])->filter(fn ($date) => $date->isFuture())->sort()->first()?->toISOString(),
        ];
    }

    public function floors()
    {
        return $this->hasMany(Floor::class);
    }

    public function admins()
    {
        return $this->hasMany(Admin::class);
    }

    public function scopeAccessibleTo($query, Admin|User $actor)
    {
        if ($actor instanceof Admin && $actor->super_admin) {
            return $query;
        }

        $mallId = $actor instanceof Admin ? $actor->mall_id : $actor->store?->mall_id;

        return $query->whereKey($mallId ?? 0);
    }
}
