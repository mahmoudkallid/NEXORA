<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorPayout extends Model
{
    protected $fillable = ['reference', 'token', 'request_hash', 'mall_id', 'store_id', 'admin_id', 'actor_name', 'amount', 'currency', 'receiver_name', 'payment_reference', 'paid_at'];

    protected $hidden = ['token', 'request_hash'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function store()
    {
        return $this->belongsTo(Store::class)->withTrashed();
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class)->withTrashed();
    }

    public function data(): array
    {
        return ['id' => $this->reference, 'storeId' => (string) $this->store_id, 'amount' => $this->amount, 'currency' => $this->currency,
            'receiver' => $this->receiver_name, 'paymentReference' => $this->payment_reference, 'actor' => $this->actor_name, 'paidAt' => $this->paid_at->toISOString()];
    }
}
