<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfferReview extends Model
{
    protected $fillable = ['content_version', 'decision', 'reason', 'admin_id', 'actor_name'];

    public function offer()
    {
        return $this->belongsTo(Offer::class);
    }
}
