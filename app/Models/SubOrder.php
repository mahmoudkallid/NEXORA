<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubOrder extends Model
{
    protected $attributes = ['status' => 0, 'version' => 1];

    protected $hidden = ['collection_nonce'];

    protected $fillable = ['reference', 'mall_id', 'store_id', 'mall_name', 'store_name', 'floor_name', 'unit', 'items_total'];

    protected function casts(): array
    {
        return ['collection_nonce' => 'encrypted', 'status' => 'integer', 'version' => 'integer', 'items_total' => 'decimal:2', 'discount_total' => 'decimal:2',
            'commission_basis_points' => 'integer', 'commission_captured_at' => 'datetime',
            'preparing_at' => 'datetime', 'prepared_at' => 'datetime', 'ready_at' => 'datetime'];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class)->withTrashed();
    }

    public function mall()
    {
        return $this->belongsTo(Mall::class)->withTrashed();
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function receipt()
    {
        return $this->hasOne(FulfillmentReceipt::class);
    }

    public function earning() {return $this->hasOne(VendorEarning::class);}

    public function scopeAccessibleTo($query, User|Admin $actor)
    {
        return $actor instanceof User ? $query->where('store_id', $actor->store_id ?? 0)
            : $query->where('mall_id', $actor->mall_id ?? 0);
    }

    public function customerData(): array
    {
        return $this->data(false);
    }

    public function vendorData(): array
    {
        // No sibling orders, parent total, customer address or other merchants' items.
        return $this->data(true) + [
            'customer' => $this->order->customer_name, 'method' => $this->order->method,
            'createdAt' => $this->order->created_at->toISOString(), 'delivered' => $this->status === 6,
        ];
    }

    protected function data(bool $vendor): array
    {
        return [
            'id' => $this->reference, 'parentId' => $this->order->reference,
            'storeId' => (string) $this->store_id, 'storeName' => $this->store_name,
            'mallId' => (string) $this->mall_id, 'mallName' => $this->mall_name,
            'status' => $this->status, 'version' => $this->version, 'total' => $this->items_total, 'discount' => $this->discount_total ?? '0.00',
            'cancelled' => $this->status === 7,
            'items' => $this->items->map(fn ($item) => $item->setRelation('subOrder', $this)->data($vendor))->all(),
        ];
    }
}
