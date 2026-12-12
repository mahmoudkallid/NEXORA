<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    protected $fillable = ['color_id', 'size', 'variant_key', 'stock', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'stock' => 'integer', 'reserved_stock' => 'integer'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function color()
    {
        return $this->belongsTo(ProductColor::class);
    }
}
