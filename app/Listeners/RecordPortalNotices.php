<?php

namespace App\Listeners;

use App\Events\CommerceChanged;
use App\Models\Admin;
use App\Models\Offer;
use App\Models\OperationEvent;
use App\Models\Order;
use App\Models\PortalNotice;
use App\Models\Product;
use App\Models\SubOrder;
use App\Models\User;

class RecordPortalNotices
{
    public function handle(CommerceChanged $event): void
    {
        $record = OperationEvent::findOrFail($event->eventId);
        $context = $record->context;
        if (str_starts_with($record->kind, 'order.')) {
            $order = Order::with('subOrders')->findOrFail($context['order_id']);
            $labels = ['created' => 'طلب جديد', 'preparing' => 'تحديث تجهيز الطلب', 'ready' => 'طلب جاهز للتجميع', 'received' => 'استلام فرع الطلب',
                'assembled' => 'اكتمل تجميع الطلب', 'pickup' => 'طلب جاهز للاستلام', 'dispatch' => 'خرج الطلب للتوصيل', 'delivered' => 'تم التسليم والتحصيل', 'cancelled' => 'أُلغي الطلب'];
            $action = substr($record->kind, 6);
            $title = $labels[$action];
            $customer = $order->user;
            if ($customer && in_array($action, ['created', 'preparing', 'ready', 'assembled', 'pickup', 'dispatch', 'delivered', 'cancelled'], true)) {
                $this->add($record, $customer, 'customer', 'customer.orders', null, null, $title, $order->reference, '/customer/tracking.html?id='.rawurlencode($order->reference));
            }
            foreach ($order->subOrders->pluck('mall_id')->unique() as $mallId) {
                foreach (Admin::where('mall_id', $mallId)->where('status', 'active')->get() as $admin) {
                    $this->add($record, $admin, 'admin', 'order.view', $mallId, null, $title, $order->reference, '/admin/dashboard#orders');
                    if (in_array($action, ['ready', 'assembled', 'cancelled'], true)) {
                        $this->add($record, $admin, 'fulfillment', 'fulfillment.view', $mallId, null, $title, $order->reference, '/fulfillment/dashboard#assembly?id='.rawurlencode($order->reference));
                    }
                }
            }
            if (in_array($action, ['created', 'delivered', 'cancelled'], true)) {
                foreach ($order->subOrders as $branch) {
                    foreach (User::where('store_id', $branch->store_id)->where('status', 'active')->get() as $vendor) {
                        $this->add($record, $vendor, 'vendor', $action === 'delivered' ? 'wallet.view' : 'suborder.view', $branch->mall_id, $branch->store_id,
                            $action === 'delivered' ? 'ثُبتت مستحقات طلب المتجر' : $title, $branch->reference, '/vendor/dashboard#'.($action === 'delivered' ? 'wallet' : 'orders'));
                    }
                }
            }
        } elseif ($record->kind === 'collection.ready') {
            $branch = SubOrder::with('order')->findOrFail($context['sub_order_id']);
            if ($branch->status !== 3 || ! $branch->collection_nonce || $branch->order->cancelled_at) {
                return;
            }
            foreach (Admin::where('mall_id', $branch->mall_id)->where('status', 'active')->get() as $admin) {
                $this->add($record, $admin, 'fulfillment', 'suborder.scan', $branch->mall_id, null,
                    'وصلت بطاقة تجميع من المتجر', mb_substr($branch->store_name.' · '.$branch->reference, 0, 180),
                    '/fulfillment/dashboard#scanner?id='.rawurlencode($branch->order->reference));
            }
        } elseif (str_starts_with($record->kind, 'offer.')) {
            $offer = Offer::with('product')->findOrFail($context['offer_id']);
            if ($record->kind === 'offer.reviewed') {
                foreach (User::where('store_id', $offer->store_id)->where('status', 'active')->get() as $vendor) {
                    $this->add($record, $vendor, 'vendor', 'offer.manage', $offer->mall_id, $offer->store_id, 'قرار مراجعة عرض المتجر', $offer->reference, '/vendor/dashboard#offers');
                }
            } else {
                foreach (Admin::where('mall_id', $offer->mall_id)->where('status', 'active')->get() as $admin) {
                    $this->add($record, $admin, 'admin', 'offer.review', $offer->mall_id, null, 'عرض متجر يحتاج الاطلاع', $offer->reference, '/admin/dashboard#promotions');
                }
            }
        } elseif ($record->kind === 'stock.low') {
            $product = Product::with('store.mall.preference')->find($context['product_id']);
            if (! $product || ! ($product->store->mall->preference?->show_alerts ?? true)) {
                return;
            }
            foreach (Admin::where('mall_id', $product->store->mall_id)->where('status', 'active')->get() as $admin) {
                $this->add($record, $admin, 'admin', 'store.view', $product->store->mall_id, null, 'مخزون منخفض', mb_substr($product->name, 0, 180), '/admin/dashboard#promotions');
            }
        }
    }

    protected function add(OperationEvent $event, Admin|User $actor, string $portal, string $ability, ?int $mallId, ?int $storeId, string $title, string $message, string $destination): void
    {
        if (! $actor->canEnterPortal($portal) || ! $actor->hasAbility($ability)) {
            return;
        }
        PortalNotice::firstOrCreate(['operation_event_id' => $event->id, 'recipient_type' => $actor instanceof Admin ? 'admin' : 'user',
            'recipient_id' => $actor->id, 'portal' => $portal], ['ability' => $ability, 'mall_id' => $mallId, 'store_id' => $storeId,
                'title' => $title, 'message' => $message, 'destination' => $destination]);
    }
}
