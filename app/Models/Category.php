<?php

namespace App\Models;

use App\Models\Concerns\TranslatesContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use SoftDeletes;
    use TranslatesContent;

    protected $fillable = [
        'code',
        'name',
        'image_path',
        'sort_order',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    public function stores()
    {
        return $this->hasMany(Store::class, 'category', 'code');
    }

    public function scopeVisible($query)
    {
        return $query->where('is_visible', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
