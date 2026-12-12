<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentTranslation extends Model
{
    protected $fillable = ['field', 'locale', 'source_hash', 'value', 'method'];

    public function translatable()
    {
        return $this->morphTo();
    }
}
