<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContractRevision extends Model
{
    protected $fillable = ['starts_on', 'ends_on', 'basis_points', 'paused', 'action', 'note', 'effective_at', 'admin_id', 'actor_name'];

    protected function casts(): array
    {
        return ['basis_points' => 'integer', 'paused' => 'boolean', 'effective_at' => 'datetime'];
    }

    public function contract()
    {
        return $this->belongsTo(StoreContract::class, 'store_contract_id');
    }
}
