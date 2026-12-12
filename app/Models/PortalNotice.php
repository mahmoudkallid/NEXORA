<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PortalNotice extends Model
{
    protected $fillable = ['operation_event_id', 'recipient_type', 'recipient_id', 'portal', 'ability', 'mall_id', 'store_id', 'title', 'message', 'destination'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function scopeVisibleTo($query, Request $request, string $portal)
    {
        $actor = $request->user();
        $type = $actor instanceof Admin ? 'admin' : 'user';
        $query->where('recipient_type', $type)->where('recipient_id', $actor->id)->where('portal', $portal);
        if (in_array($portal, ['admin', 'fulfillment'], true)) {
            $query->where('mall_id', $actor->mall_id);
        }
        if ($portal === 'vendor') {
            $query->where('store_id', $actor->store_id)->where('mall_id', $actor->store->mall_id);
        }
        $abilities = (clone $query)->distinct()->pluck('ability')->filter(fn ($ability) => $actor->hasAbility($ability));

        return $query->whereIn('ability', $abilities);
    }

    public function data(): array
    {
        return ['id' => $this->id, 'title' => $this->title, 'message' => $this->message, 'destination' => $this->destination,
            'unread' => ! $this->read_at, 'createdAt' => $this->created_at->toISOString()];
    }
}
