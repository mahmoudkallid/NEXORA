<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $attributes = ['reservation_status' => 'held'];

    protected $fillable = [
        'product_id', 'product_variant_id', 'name', 'category', 'color_key', 'color_name', 'size',
        'image_path', 'image_category', 'unit_price', 'quantity', 'line_total', 'reservation_status', 'base_unit_price', 'offer_reference',
    ];

    protected $hidden = ['image_path'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_price' => 'decimal:2', 'line_total' => 'decimal:2', 'base_unit_price' => 'decimal:2'];
    }

    public function subOrder()
    {
        return $this->belongsTo(SubOrder::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function data(bool $vendor = false): array
    {
        $image = $this->image_path ? route($vendor ? 'user.order-items.photo' : 'customer.order-items.photo', [
            'item' => $this->id, 'extension' => pathinfo($this->image_path, PATHINFO_EXTENSION),
        ], false) : '/assets/category-'.$this->image_category.'.jpg';

        return [
            'productId' => (string) $this->product_id, 'storeId' => (string) $this->subOrder->store_id,
            'name' => $this->name, 'category' => $this->category,
            'color' => $this->color_key, 'colorName' => $this->color_name, 'size' => $this->size,
            'price' => $this->unit_price, 'quantity' => $this->quantity, 'lineTotal' => $this->line_total, 'image' => $image,
        ];
    }
}
