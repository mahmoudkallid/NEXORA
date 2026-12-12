<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class CommissionRate extends Model
{
    protected $fillable = ['basis_points', 'effective_at', 'admin_id', 'actor_name'];

    protected function casts(): array
    {
        return ['basis_points' => 'integer', 'effective_at' => 'datetime'];
    }

    public function mall()
    {
        return $this->belongsTo(Mall::class)->withTrashed();
    }

    public static function snapshotFor(Store $store, CarbonInterface $at): array
    {
        $mall = $store->mall->loadMissing('commissionRates', 'contracts.revisions');
        $day = $at->copy()->timezone(config('finance.timezone'))->toDateString();
        foreach ($mall->contracts->where('store_id', $store->id)->sortByDesc('id') as $contract) {
            $revision = $contract->revisions->filter(fn ($r) => $r->effective_at->lte($at))->last();
            if ($revision && ! $revision->paused && $revision->starts_on <= $day && $revision->ends_on >= $day) {
                return ['basis_points' => $revision->basis_points, 'source' => $contract->reference];
            }
        }
        $rate = $mall->commissionRates->filter(fn ($r) => $r->effective_at->lte($at))->last();

        return ['basis_points' => $rate?->basis_points ?? config('finance.default_commission_basis_points'), 'source' => 'default'];
    }

    public static function fee(int $cents, int $basisPoints): int
    {
        // Half-up in integer cents; split before multiplying to avoid large-total overflow.
        return intdiv($cents, 10000) * $basisPoints + intdiv(($cents % 10000) * $basisPoints + 5000, 10000);
    }

    public static function percent(int $basisPoints): string
    {
        return ShoppingCart::decimal($basisPoints);
    }
}
