<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class Order extends Model
{
    protected $attributes = ['status' => 0, 'version' => 1, 'payment_status' => 'unpaid'];

    protected $fillable = [
        'reference', 'checkout_token', 'request_hash', 'currency', 'method', 'payment_method',
        'customer_name', 'customer_phone', 'customer_city', 'customer_area', 'customer_address', 'notes',
        'items_total', 'delivery_fee', 'total',
    ];

    protected $hidden = ['checkout_token', 'request_hash'];

    protected function casts(): array
    {
        return ['assembled_at' => 'datetime', 'handoff_at' => 'datetime', 'delivered_at' => 'datetime', 'cancelled_at' => 'datetime',
            'status' => 'integer', 'version' => 'integer', 'items_total' => 'decimal:2', 'delivery_fee' => 'decimal:2', 'total' => 'decimal:2', 'discount_total' => 'decimal:2'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function subOrders()
    {
        return $this->hasMany(SubOrder::class)->orderBy('id');
    }

    public function events()
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    public function cashReceipt()
    {
        return $this->hasOne(OrderCashReceipt::class);
    }

    public function cancellable(): bool
    {
        if ($this->cancelled_at || $this->payment_status !== 'unpaid' || $this->status < 0 || $this->status >= 5) {
            return false;
        }

        return config('orders.manager_cancel_before_handoff') && $this->subOrders->isNotEmpty();
    }

    // Caller holds the mall/order/branch locks inside its transaction. No financial settlement occurs here.
    public function settleReservations(bool $release): void
    {
        $items = OrderItem::whereIn('sub_order_id', $this->subOrders->pluck('id'))->with('subOrder')->orderBy('id')->lockForUpdate()->get();
        abort_unless($items->isNotEmpty() && $items->every(fn ($item) => $item->reservation_status === 'held' && $item->quantity > 0),
            409, 'حالة حجز المخزون غير متطابقة. لم تُحفظ العملية.');
        $required = $items->groupBy('product_id')->map->sum('quantity');
        $variantRequired = $items->whereNotNull('product_variant_id')->groupBy('product_variant_id')->map->sum('quantity');
        $products = Product::withTrashed()->whereIn('id', $required->keys())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $variants = ProductVariant::whereIn('id', $variantRequired->keys())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        abort_unless($products->count() === $required->count() && $variants->count() === $variantRequired->count(), 409, 'مرجع المخزون التاريخي غير متاح.');
        foreach ($items as $item) {
            $product = $products->get($item->product_id);
            abort_unless($product->store_id === $item->subOrder->store_id
                && (! $item->product_variant_id || $variants->get($item->product_variant_id)->product_id === $product->id), 409, 'حجز غير مطابق لمتجر المنتج.');
        }
        foreach ($required as $id => $quantity) {
            $product = $products->get($id);
            abort_unless($product->reserved_stock >= $quantity, 409, 'الكمية المحجوزة غير كافية. لم تُحفظ العملية.');
            $product->reserved_stock -= $quantity;
            if ($release) {
                $product->stock += $quantity;
            }
            $product->version++;
            $product->save();
        }
        foreach ($variantRequired as $id => $quantity) {
            $variant = $variants->get($id);
            abort_unless($variant->reserved_stock >= $quantity, 409, 'حجز خيار المنتج غير متطابق. لم تُحفظ العملية.');
            $variant->reserved_stock -= $quantity;
            if ($release) {
                $variant->stock += $quantity;
            }
            $variant->save();
        }
        foreach ($items as $item) {
            $item->reservation_status = $release ? 'released' : 'consumed';
            $item->save();
        }
    }

    public function cancelFor(Admin $actor, string $reason): bool
    {
        Gate::forUser($actor)->authorize('order.cancel');
        abort_unless($this->subOrders->isNotEmpty()
            && $this->subOrders->every(fn ($branch) => $branch->mall_id === $actor->mall_id), 404);
        if ($this->cancelled_at) {
            abort_unless(hash_equals($this->cancellation_reason, $reason), 409, 'الطلب ملغى سابقًا بسبب مختلف.');

            return true;
        }
        abort_unless($this->cancellable() && ! $this->cashReceipt()->exists(), 409, 'الإلغاء غير متاح في المرحلة الحالية.');
        $previous = $this->status;
        $this->settleReservations(true);
        foreach ($this->subOrders as $branch) {
            $branch->status = 7;
            $branch->version++;
            $branch->collection_nonce = null;
            $branch->save();
        }
        $this->status = 7;
        $this->payment_status = 'cancelled';
        $this->version++;
        $this->cancelled_at = now();
        $this->cancellation_reason = $reason;
        $this->cancellation_actor_name = $actor->name;
        $this->cancelled_by_admin_id = $actor->id;
        $this->save();
        $this->events()->create(['user_id' => $this->cancelled_by_user_id, 'admin_id' => $this->cancelled_by_admin_id,
            'actor_name' => $actor->name, 'action' => 'cancelled', 'from_status' => $previous, 'to_status' => 7]);
        OperationEvent::record('order:'.$this->id.':cancelled', 'order.cancelled', ['order_id' => $this->id]);

        return false;
    }

    public function scopeAccessibleTo($query, User $user)
    {
        return $query->where('user_id', $user->id);
    }

    public function customerData(bool $manager = false): array
    {
        return [
            'id' => $this->reference, 'version' => $this->version, 'createdAt' => $this->created_at->toISOString(),
            'status' => $this->status, 'method' => $this->method, 'currency' => $this->currency,
            'paymentMethod' => $this->payment_method, 'paymentStatus' => $this->payment_status,
            'cancelled' => (bool) $this->cancelled_at, 'cancelledAt' => $this->cancelled_at?->toISOString(),
            'cancellationReason' => $this->cancellation_reason,
            'canCancel' => $manager && Gate::allows('order.cancel') && $this->cancellable(),
            'payment' => $this->cashReceipt?->data(), 'deliveredAt' => $this->delivered_at?->toISOString(),
            'customer' => ['name' => $this->customer_name, 'phone' => $this->customer_phone,
                'city' => $this->customer_city, 'area' => $this->customer_area,
                'address' => $this->customer_address ?? '', 'notes' => $this->notes ?? ''],
            'itemsTotal' => $this->items_total, 'delivery' => $this->delivery_fee,
            'discount' => $this->discount_total ?? '0.00', 'total' => $this->total,
            'subOrders' => $this->subOrders->map(fn ($subOrder) => $subOrder->setRelation('order', $this)->customerData())->all(),
        ];
    }

    public static function cents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '00');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }
}
