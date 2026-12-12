<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StorePreference extends Model
{
    protected $fillable = ['contact', 'hours', 'compact', 'logo_path', 'hero_path'];

    protected $hidden = ['logo_path', 'hero_path'];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}
