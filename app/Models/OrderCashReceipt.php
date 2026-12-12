<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderCashReceipt extends Model
{
    protected $fillable = ['reference', 'admin_id', 'officer_name', 'receiver_name', 'amount', 'currency', 'payment_method', 'collected_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'collected_at' => 'datetime'];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function officer()
    {
        return $this->belongsTo(Admin::class, 'admin_id')->withTrashed();
    }

    public function data(): array
    {
        return ['id' => $this->reference, 'amount' => $this->amount, 'currency' => $this->currency,
            'method' => $this->payment_method, 'receiver' => $this->receiver_name,
            'collectedAt' => $this->collected_at->toISOString()];
    }
}
