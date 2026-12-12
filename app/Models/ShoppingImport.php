<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShoppingImport extends Model
{
    protected $primaryKey = 'token';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['token', 'shopping_cart_id', 'payload_hash'];
}
