<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MallPreference extends Model
{
    protected $fillable = ['contact', 'low_stock', 'review_offers', 'show_alerts'];

    protected function casts(): array
    {
        return ['low_stock' => 'integer', 'review_offers' => 'boolean', 'show_alerts' => 'boolean'];
    }

    public function mall()
    {
        return $this->belongsTo(Mall::class);
    }
}
