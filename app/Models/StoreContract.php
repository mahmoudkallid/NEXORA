<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreContract extends Model
{
    protected $attributes = ['version' => 1];

    protected $fillable = ['reference', 'store_id', 'renewed_from_id', 'creation_token', 'request_hash'];

    protected $hidden = ['creation_token', 'request_hash'];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    public function store()
    {
        return $this->belongsTo(Store::class)->withTrashed();
    }

    public function mall()
    {
        return $this->belongsTo(Mall::class)->withTrashed();
    }

    public function revisions()
    {
        return $this->hasMany(ContractRevision::class)->orderBy('id');
    }

    public function renewedFrom()
    {
        return $this->belongsTo(self::class, 'renewed_from_id');
    }

    public function data(): array
    {
        return ['id' => $this->reference, 'storeId' => (string) $this->store_id, 'version' => $this->version,
            'renewedFrom' => $this->renewedFrom?->reference,
            'history' => $this->revisions->map(fn ($r) => ['at' => $r->effective_at->getTimestampMs(), 'start' => $r->starts_on,
                'end' => $r->ends_on, 'rate' => CommissionRate::percent($r->basis_points), 'note' => $r->note, 'paused' => $r->paused,
                'action' => ['create' => 'إنشاء', 'edit' => 'تعديل', 'renew' => 'تجديد', 'stop' => 'إيقاف'][$r->action],
                'actor' => $r->actor_name])->all()];
    }
}
