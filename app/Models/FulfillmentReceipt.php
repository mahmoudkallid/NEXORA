<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FulfillmentReceipt extends Model
{
    protected $fillable = ['admin_id', 'officer_name', 'method', 'received_at'];

    protected function casts(): array
    {
        return ['received_at' => 'datetime'];
    }

    public function subOrder()
    {
        return $this->belongsTo(SubOrder::class);
    }

    public function officer()
    {
        return $this->belongsTo(Admin::class, 'admin_id')->withTrashed();
    }
}
