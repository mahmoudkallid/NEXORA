<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorEarning extends Model
{
    protected $fillable = ['sub_order_id', 'mall_id', 'store_id', 'order_cash_receipt_id', 'gross', 'basis_points', 'commission', 'net', 'currency', 'rate_source', 'earned_at'];

    protected function casts(): array
    {
        return ['gross' => 'decimal:2', 'commission' => 'decimal:2', 'net' => 'decimal:2', 'basis_points' => 'integer', 'earned_at' => 'datetime'];
    }

    public function subOrder()
    {
        return $this->belongsTo(SubOrder::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class)->withTrashed();
    }

    public function cashReceipt()
    {
        return $this->belongsTo(OrderCashReceipt::class, 'order_cash_receipt_id');
    }

    // Caller holds mall/order/branch locks and saves cash, state, stock and audit in the same transaction.
    public static function post(SubOrder $branch, OrderCashReceipt $receipt): self
    {
        $existing = self::where('sub_order_id', $branch->id)->first();
        if ($existing) {
            return $existing;
        }
        $branch->load('items');
        $order = $branch->order;
        abort_unless($branch->status === 6 && $order->status === 6 && $order->payment_status === 'paid' && ! $order->cancelled_at
            && $receipt->order_id === $order->id && $receipt->currency === $order->currency
            && Order::cents($receipt->amount) === Order::cents($order->total)
            && $branch->items->isNotEmpty() && $branch->items->every(fn ($item) => $item->reservation_status === 'consumed'), 409, 'لا يستحق القيد قبل التسليم والتحصيل واستهلاك الحجز.');
        $store = Store::withTrashed()->whereKey($branch->store_id)->lockForUpdate()->firstOrFail();
        abort_unless($store->mall_id === $branch->mall_id, 409);
        $gross = Order::cents($branch->items_total);
        $points = $branch->commission_basis_points ?? config('finance.legacy_commission_basis_points');
        $fee = CommissionRate::fee($gross, $points);
        $entry = self::create(['sub_order_id' => $branch->id, 'mall_id' => $branch->mall_id, 'store_id' => $branch->store_id,
            'order_cash_receipt_id' => $receipt->id, 'gross' => $branch->items_total, 'basis_points' => $points,
            'commission' => ShoppingCart::decimal($fee), 'net' => ShoppingCart::decimal($gross - $fee), 'currency' => $order->currency,
            'rate_source' => $branch->commission_source ?? 'legacy-no-rate', 'earned_at' => $receipt->collected_at]);
        $store->wallet_version++;
        $store->save();

        return $entry;
    }

    public function data(): array
    {
        return ['id' => $this->subOrder->reference, 'storeId' => (string) $this->store_id,
            'createdAt' => $this->subOrder->order->created_at->toISOString(), 'earnedAt' => $this->earned_at->toISOString(),
            'gross' => $this->gross, 'percent' => CommissionRate::percent($this->basis_points), 'commission' => $this->commission,
            'net' => $this->net, 'currency' => $this->currency, 'source' => $this->rate_source];
    }
}
