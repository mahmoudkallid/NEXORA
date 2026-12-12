<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    protected $fillable = ['reference', 'mall_id', 'product_id', 'type', 'value', 'starts_at', 'ends_at', 'creation_token', 'request_hash'];

    protected $attributes = ['version' => 1, 'content_version' => 1, 'enabled' => true, 'requires_review' => false, 'reason' => ''];

    protected $hidden = ['creation_token', 'request_hash'];

    protected function casts(): array
    {
        return ['value' => 'decimal:2', 'version' => 'integer', 'content_version' => 'integer', 'reviewed_version' => 'integer',
            'enabled' => 'boolean', 'requires_review' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function store()
    {
        return $this->belongsTo(Store::class)->withTrashed();
    }

    public function mall()
    {
        return $this->belongsTo(Mall::class)->withTrashed();
    }

    public function reviews()
    {
        return $this->hasMany(OfferReview::class)->orderBy('id');
    }

    public function reviewState(Mall $mall): string
    {
        if (in_array($this->decision, ['rejected', 'stopped'], true)) {
            return $this->decision;
        }
        if ($this->decision === 'approved' && $this->reviewed_version === $this->content_version) {
            return 'approved';
        }

        return $this->requires_review || $mall->preference?->review_offers ? 'pending' : 'open';
    }

    public function amount(int $baseCents): int
    {
        return $this->type === 'fixed' ? $baseCents - Order::cents($this->value)
            : CommissionRate::fee($baseCents, 10000 - Order::cents($this->value));
    }

    public function eligible(Mall $mall): bool
    {
        return in_array($this->reviewState($mall), ['open', 'approved'], true);
    }

    public function data(?Product $product = null): array
    {
        $product ??= $this->product;
        $mall = ($product->store?->mall ?? $this->mall)->loadMissing('preference');
        $review = $this->reviewState($mall);
        $state = ! $this->enabled ? 'paused' : (now()->lt($this->starts_at) ? 'upcoming' : (now()->gte($this->ends_at) ? 'ended' : 'active'));
        $timing = $state;
        if (! in_array($review, ['open', 'approved'], true)) {
            $state = $review;
        } elseif ($this->amount(Order::cents($product->price)) < 1) {
            $state = 'invalid';
        }

        return ['id' => $this->reference, 'productId' => (string) $this->product_id, 'storeId' => (string) $this->store_id,
            'version' => $this->version, 'contentVersion' => $this->content_version, 'type' => $this->type, 'value' => $this->value,
            'start' => $this->starts_at->getTimestampMs(), 'end' => $this->ends_at->getTimestampMs(), 'enabled' => $this->enabled,
            'decision' => $review, 'timing' => $timing, 'state' => $state, 'reason' => $this->reason];
    }

    public static function pricing(Product $product, ?CarbonInterface $at = null): array
    {
        $at ??= now();
        $base = Order::cents($product->price);
        $price = $base;
        $selected = null;
        $mall = $product->store->mall->loadMissing('preference');
        foreach ($product->offers as $offer) {
            if (! $offer->enabled || ! $offer->eligible($mall) || $at->lt($offer->starts_at) || $at->gte($offer->ends_at)) {
                continue;
            }
            $amount = $offer->amount($base);
            if ($amount >= 1 && $amount < $price) {
                $price = $amount;
                $selected = $offer;
            }
        }

        return ['cents' => $price, 'base' => $base, 'offer' => $selected?->reference, 'offerVersion' => $selected?->version];
    }
}
