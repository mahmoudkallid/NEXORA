<?php

namespace App\Models;

use App\Models\Concerns\TranslatesContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Store extends Model
{
    use SoftDeletes;
    use TranslatesContent;

    protected $attributes = ['wallet_version' => 1];

    protected $with = ['contentTranslations'];

    protected $fillable = ['mall_id', 'floor_id', 'name', 'slug', 'description', 'status', 'category', 'unit', 'pending_approval'];

    const CATEGORIES = [
        'fashion' => 'الألبسة والموضة', 'electronics' => 'الإلكترونيات',
        'beauty' => 'العطور والتجميل', 'food' => 'المطاعم والمقاهي',
        'home' => 'المنزل والمفروشات', 'kids' => 'الأطفال',
    ];

    protected function casts(): array
    {
        return ['version' => 'integer', 'wallet_version' => 'integer', 'pending_approval' => 'boolean'];
    }

    public function mall()
    {
        return $this->belongsTo(Mall::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function offers()
    {
        return $this->hasMany(Offer::class)->orderBy('id');
    }

    public function preference()
    {
        return $this->hasOne(StorePreference::class);
    }

    public function brandingData(bool $public = false): array
    {
        $this->loadMissing('preference');
        $data = ['contact' => $this->preference?->contact ?? '', 'hours' => $this->preference?->hours ?? '', 'compact' => $this->preference?->compact ?? 'no'];
        foreach (['logo', 'hero'] as $kind) {
            $data[$kind] = $this->preference?->{$kind.'_path'} ? route($public ? 'catalog.store-photo' : 'user.stores.photo', ['store' => $this->id, 'kind' => $kind, 'v' => $this->version], false) : '';
        }

        return $data;
    }

    public function subOrders()
    {
        return $this->hasMany(SubOrder::class);
    }

    public function earnings()
    {
        return $this->hasMany(VendorEarning::class)->orderBy('id');
    }

    public function payouts()
    {
        return $this->hasMany(VendorPayout::class)->orderBy('id');
    }

    public function walletData(): array
    {
        $this->loadMissing('earnings.subOrder.order', 'payouts', 'subOrders.order');
        $earned = $this->earnings->sum(fn ($entry) => Order::cents($entry->net));
        $paid = $this->payouts->sum(fn ($entry) => Order::cents($entry->amount));
        abort_if($paid > $earned, 409, 'رصيد المحفظة غير متطابق؛ راجع سجل التسويات.');
        $entries = $this->earnings->keyBy('sub_order_id');

        return ['storeId' => (string) $this->id, 'name' => $this->name, 'version' => $this->wallet_version, 'currency' => config('orders.currency'),
            'available' => ShoppingCart::decimal($earned - $paid), 'earned' => ShoppingCart::decimal($earned), 'paidOut' => ShoppingCart::decimal($paid),
            'rate' => CommissionRate::percent(CommissionRate::snapshotFor($this, now())['basis_points']),
            'orders' => $this->subOrders->filter(fn ($branch) => $branch->status !== 7 && ! $branch->order->cancelled_at)->map(fn ($branch) => [
                'id' => $branch->reference, 'parentId' => $branch->order->reference, 'total' => $branch->items_total, 'createdAt' => $branch->order->created_at->toISOString(),
                'status' => $branch->status, 'parentStatus' => $branch->order->status, 'percent' => CommissionRate::percent($branch->commission_basis_points ?? 0),
                'earning' => $entries->get($branch->id)?->data(),
            ])->values()->all(),
            'payouts' => $this->payouts->map->data()->all()];
    }

    public function floor()
    {
        return $this->belongsTo(Floor::class);
    }

    public function managerData(): array
    {
        return [
            'id' => (string) $this->id, 'recordId' => $this->id, 'version' => $this->version,
            'name' => $this->name, 'description' => $this->description ?? '',
            'adminState' => $this->status === 'active' ? 'active' : ($this->pending_approval ? 'pending' : 'paused'),
            'category' => $this->category ?? '', 'floor' => $this->floor_id ? (string) $this->floor_id : '',
            'unit' => $this->unit ?? '',
        ];
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'active')->where('pending_approval', false)
            ->whereHas('mall', fn ($mall) => $mall->published());
    }

    public function publicData(): array
    {
        $category = array_key_exists($this->category ?? '', self::CATEGORIES) ? $this->category : 'fashion';
        $image = $this->brandingData(true)['hero'] ?: '/assets/category-'.$category.'.jpg';
        // Use the approved category palettes and editorial headings from catalog.js.
        $theme = [
            'fashion' => ['THE ROYAL EDIT · 2026', "تفاصيل تُشبهك.\nأناقة تُحكى.", '#761c35'],
            'electronics' => ['THE EVERYDAY UPGRADE', "تفاصيل أذكى.\nليوم أسهل.", '#293e51'],
            'beauty' => ['THE BEAUTY RITUAL', "لكِ لحظتك.\nولها عطرك.", '#8b5364'],
            'food' => ['A MOMENT FOR YOURSELF', "خذ وقتك.\nواختر مزاجك.", '#71513b'],
            'home' => ['THE WARM LIVING EDIT', "بيتك، بطريقتك.\nتفصيل بعد تفصيل.", '#5f634f'],
            'kids' => ['SMALL THINGS, BIG JOY', "فرحة صغيرة.\nوعالم كبير.", '#9a574c'],
        ][$category];

        return [
            'id' => (string) $this->id, 'mallId' => (string) $this->mall_id,
            'mallName' => $this->mall->getTranslation('name'), 'mallUrl' => route('catalog.mall', ['mall' => $this->mall_id], false),
            'name' => $this->getTranslation('name'), 'english' => 'NEXORA', 'category' => $category,
            'floor' => $this->floor_id ? (string) $this->floor_id : '',
            'floorName' => $this->floor?->getTranslation('name') ?? 'الطابق غير محدد', 'unit' => $this->unit ?? '',
            'description' => $this->getTranslation('description') ?? '', 'status' => 'open', 'featured' => $this->id,
            'monogram' => mb_substr($this->getTranslation('name'), 0, 2), 'image' => $image, 'gallery' => [$image],
            'logo' => $this->brandingData(true)['logo'], 'contact' => $this->brandingData(true)['contact'], 'hours' => $this->brandingData(true)['hours'],
            'hero' => $image, 'eyebrow' => $theme[0], 'headline' => $theme[1],
            'intro' => $this->getTranslation('description') ?: self::CATEGORIES[$category], 'tone' => $theme[2],
            'location' => implode(' · ', array_filter([$this->mall->getTranslation('name'), $this->floor?->getTranslation('name'), $this->unit])),
            // SQL floors/units are not coordinates in the illustrative 3D drawing.

            'isDemo' => false,
        ];
    }

    public function scopeAccessibleTo($query, Admin|User $actor)
    {
        if ($actor instanceof Admin) {
            return $actor->super_admin ? $query : $query->where('mall_id', $actor->mall_id ?? 0);
        }

        return $query->whereKey($actor->store_id ?? 0);
    }
}
