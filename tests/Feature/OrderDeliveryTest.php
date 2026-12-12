<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Mall;
use App\Models\Order;
use App\Models\OrderCashReceipt;
use App\Models\OrderEvent;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;
use Tests\TestCase;

class OrderDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private Mall $mall;
    private Order $order;
    private Admin $officer;
    private Admin $manager;
    private User $customer;
    private array $products = [];
    private array $branches = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->mall = Mall::create(['name' => 'مول الحمرا', 'slug' => 'hamra', 'city' => 'حلب', 'status' => 'active']);
        $this->customer = User::create(['name' => 'الزبون', 'email' => 'buyer@example.test', 'password' => 'Private-password-123', 'status' => 'active']);
        $this->customer->roles()->sync([Role::where('name', 'customer')->value('id')]);
        $this->order = $this->customer->orders()->create(['reference' => 'NX-'.Str::ulid(), 'checkout_token' => Str::uuid(), 'request_hash' => str_repeat('a', 64),
            'currency' => 'USD', 'method' => 'delivery', 'payment_method' => 'cash_on_delivery', 'customer_name' => 'اسم خاص', 'customer_phone' => '+963912345678',
            'customer_city' => 'حلب', 'customer_area' => 'الفرقان', 'customer_address' => 'عنوان خاص', 'items_total' => '20.20', 'delivery_fee' => '1.00', 'total' => '21.20']);
        for ($i = 0; $i < 2; $i++) {
            $store = $this->mall->stores()->create(['name' => 'المتجر '.$i, 'slug' => 'store-'.$i, 'category' => 'fashion', 'status' => 'active']);
            $product = $store->products()->create(['name' => 'منتج '.$i, 'category' => 'ملابس', 'price' => '5.05']);
            $product->forceFill(['stock' => 8, 'reserved_stock' => 2])->save();
            $branch = $this->order->subOrders()->create(['reference' => $this->order->reference.'-'.($i + 1), 'mall_id' => $this->mall->id,
                'store_id' => $store->id, 'mall_name' => $this->mall->name, 'store_name' => $store->name, 'items_total' => '10.10']);
            $branch->items()->create(['product_id' => $product->id, 'name' => $product->name, 'category' => $product->category,
                'unit_price' => '5.05', 'quantity' => 2, 'line_total' => '10.10', 'image_category' => 'fashion']);
            $this->products[] = $product;$this->branches[] = $branch;
        }
        $this->manager = $this->admin('mall_manager');
        $this->officer = $this->admin('officer');
        app(EnableTwoFactorAuthentication::class)($this->officer);
        $this->officer->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->signOfficer();
    }

    private function admin(string $role, ?Mall $mall = null): Admin
    {
        $actor = Admin::create(['name' => 'موظف '.$role, 'email' => Str::uuid().'@example.test', 'password' => 'Private-password-123', 'status' => 'active', 'mall_id' => ($mall ?? $this->mall)->id]);
        $actor->roles()->sync([Role::where('name', $role)->value('id')]);
        return $actor;
    }

    private function signOfficer(?Admin $actor = null): void
    {
        $actor ??= $this->officer;
        $this->actingAs($actor, 'admin')->withSession(['nexora.fulfillment.version' => $actor->version, 'nexora.two_factor.admin' => (string) $actor->id]);
    }

    private function signManager(?Admin $actor = null): void
    {
        $actor ??= $this->manager;
        $this->actingAs($actor, 'admin')->withSession(['nexora.admin.version' => $actor->version]);
    }

    private function packed(): void
    {
        $this->order->forceFill(['status' => 4, 'assembled_at' => now()])->save();
        foreach ($this->branches as $branch) {
            $branch->forceFill(['status' => 4])->save();
            $branch->receipt()->create(['admin_id' => $this->officer->id, 'officer_name' => $this->officer->name, 'method' => 'qr', 'received_at' => now()]);
        }
    }

    private function handoff(?string $action = null, ?int $version = null)
    {
        return $this->postJson('/fulfillment/orders/'.$this->order->reference.'/handoff', ['action' => $action ?? ($this->order->method === 'pickup' ? 'pickup' : 'dispatch'), 'version' => $version ?? $this->order->fresh()->version]);
    }

    private function deliver(array $override = [])
    {
        return $this->postJson('/fulfillment/orders/'.$this->order->reference.'/deliver', array_replace(['version' => $this->order->fresh()->version,
            'receiver_name' => 'محمود المستلم', 'cash_received' => $this->order->total, 'confirmed' => true], $override));
    }

    private function cancel(array $override = [])
    {
        return $this->postJson('/admin/dashboard/orders/'.$this->order->reference.'/cancel', array_replace(['version' => $this->order->fresh()->version, 'reason' => 'تعذر تجهيز الطلب'], $override));
    }

    private function assertReservations(string $state, int $available, int $held): void
    {
        foreach ($this->products as $product) {
            $this->assertSame($available, $product->fresh()->stock);
            $this->assertSame($held, $product->fresh()->reserved_stock);
        }
        foreach ($this->branches as $branch) {$this->assertSame($state, $branch->items()->first()->reservation_status);}
    }

    public function test_dispatch_remains_unpaid_and_reserves_stock_until_exact_cash_delivery(): void
    {
        $this->packed();$this->handoff()->assertOk()->assertJsonPath('replayed', false)->assertJsonPath('orders.0.status', 5);
        $this->assertReservations('held', 8, 2);$this->assertSame('unpaid', $this->order->fresh()->payment_status);
        $this->assertDatabaseCount('order_cash_receipts', 0);
        $this->deliver()->assertOk()->assertJsonPath('replayed', false)->assertJsonPath('orders.0.status', 6)
            ->assertJsonPath('orders.0.paymentStatus', 'paid')->assertJsonPath('orders.0.payment.amount', '21.20');
        $this->assertReservations('consumed', 8, 0);$this->assertSame([6, 6], $this->order->subOrders()->pluck('status')->all());
        $this->assertDatabaseHas('order_cash_receipts', ['order_id' => $this->order->id, 'admin_id' => $this->officer->id, 'receiver_name' => 'محمود المستلم', 'currency' => 'USD', 'payment_method' => 'cash_on_delivery']);
        $this->assertNotNull($this->order->fresh()->delivered_at);
        $this->assertDatabaseHas('order_events', ['action' => 'delivered', 'from_status' => 5, 'to_status' => 6, 'admin_id' => $this->officer->id]);
    }

    public function test_pickup_uses_its_free_historic_total_and_never_dispatches(): void
    {
        $this->order->forceFill(['method' => 'pickup', 'delivery_fee' => '0.00', 'total' => '20.20'])->save();$this->packed();
        $this->handoff('dispatch')->assertUnprocessable();$this->handoff('pickup')->assertOk();
        $this->assertDatabaseHas('order_events', ['action' => 'pickup_ready']);
        $this->deliver(['cash_received' => '21.20'])->assertUnprocessable();$this->deliver()->assertOk();
        $this->assertSame('20.20', OrderCashReceipt::first()->amount);$this->assertReservations('consumed', 8, 0);
    }

    public function test_missing_assembly_or_any_unreceived_branch_blocks_handoff_and_payment(): void
    {
        $this->handoff()->assertConflict();$this->deliver()->assertConflict();$this->packed();
        $this->branches[1]->receipt()->delete();$this->handoff()->assertConflict();$this->deliver()->assertConflict();
        $this->assertDatabaseCount('order_cash_receipts', 0);$this->assertReservations('held', 8, 2);
    }

    public function test_stale_versions_are_rejected_but_lost_responses_replay_without_duplicate_cash_or_stock(): void
    {
        $this->packed();$this->order->forceFill(['version' => 3])->save();$this->handoff(null, 2)->assertConflict();
        $this->handoff(null, 3)->assertOk();$this->handoff(null, 3)->assertOk()->assertJsonPath('replayed', true);
        $this->deliver(['version' => 3])->assertConflict();$version = $this->order->fresh()->version;
        $this->deliver(['version' => $version])->assertOk();$this->deliver(['version' => $version])->assertOk()->assertJsonPath('replayed', true);
        $this->deliver(['version' => $version, 'receiver_name' => 'اسم آخر'])->assertConflict();
        $this->assertDatabaseCount('order_cash_receipts', 1);$this->assertSame(1, OrderEvent::where('action', 'delivered')->count());
        $this->assertSame($version + 1, $this->order->fresh()->version);$this->assertReservations('consumed', 8, 0);
    }

    public function test_receiver_confirmation_and_exact_decimal_cash_are_required_and_privileged_fields_rejected(): void
    {
        $this->packed();$this->handoff()->assertOk();
        foreach (['21.19', '21.21', '21.201', '-21.20', '2.12e1', [], '99999999999999999'] as $amount) {$this->deliver(['cash_received' => $amount])->assertUnprocessable();}
        foreach ([['confirmed' => false], ['confirmed' => null], ['receiver_name' => ''], ['receiver_name' => ['bad']], ['total' => '0'], ['payment_status' => 'paid'], ['admin_id' => 999], ['currency' => 'EUR']] as $invalid) {$this->deliver($invalid)->assertUnprocessable();}
        $this->assertDatabaseCount('order_cash_receipts', 0);$this->assertReservations('held', 8, 2);
    }

    public function test_catalog_prices_and_current_mall_fee_cannot_reprice_a_paid_snapshot(): void
    {
        $this->packed();$this->handoff()->assertOk();$this->mall->forceFill(['delivery_fee' => '100.00'])->save();
        foreach ($this->products as $product) {$product->forceFill(['price' => '999.99', 'name' => 'اسم جديد'])->save();}
        $this->deliver()->assertOk();$this->assertSame('21.20', OrderCashReceipt::first()->amount);
        $this->assertSame('1.00', $this->order->fresh()->delivery_fee);$this->assertSame('منتج 0', $this->branches[0]->items()->first()->name);
    }

    public function test_corrupt_reservations_roll_back_all_prior_product_writes_and_payment(): void
    {
        $this->packed();$this->handoff()->assertOk();$this->products[1]->forceFill(['reserved_stock' => 1])->save();
        $this->deliver()->assertConflict();$this->assertSame(2, $this->products[0]->fresh()->reserved_stock);
        $this->assertSame('held', $this->branches[0]->items()->first()->reservation_status);$this->assertSame(5, $this->order->fresh()->status);
        $this->assertDatabaseCount('order_cash_receipts', 0);$this->assertSame(0, OrderEvent::where('action', 'delivered')->count());
    }

    public function test_receipt_failure_rolls_back_consumption_and_every_order_state(): void
    {
        $this->packed();$this->handoff()->assertOk();OrderCashReceipt::creating(fn () => throw new \RuntimeException('cash log unavailable'));
        try {$this->deliver()->assertStatus(500);} finally {OrderCashReceipt::flushEventListeners();}
        $this->assertReservations('held', 8, 2);$this->assertSame('unpaid', $this->order->fresh()->payment_status);$this->assertSame([5, 5], $this->order->subOrders()->pluck('status')->all());
        $this->deliver()->assertOk();
    }

    public function test_audit_failure_rolls_back_handoff_and_final_delivery_including_cash_receipt(): void
    {
        $this->packed();OrderEvent::creating(fn () => throw new \RuntimeException('audit unavailable'));
        try {$this->handoff()->assertStatus(500);} finally {OrderEvent::flushEventListeners();}
        $this->assertSame(4, $this->order->fresh()->status);$this->assertNull($this->order->fresh()->handoff_at);$this->handoff()->assertOk();
        OrderEvent::creating(fn () => throw new \RuntimeException('audit unavailable'));
        try {$this->deliver()->assertStatus(500);} finally {OrderEvent::flushEventListeners();}
        $this->assertDatabaseCount('order_cash_receipts', 0);$this->assertReservations('held', 8, 2);$this->assertSame(5, $this->order->fresh()->status);
    }

    public function test_delivery_ability_is_required_for_actions_and_contact_details(): void
    {
        $this->packed();Role::where('name', 'officer')->first()->abilities()->where('ability', 'order.deliver')->update(['type' => 'deny']);
        $this->getJson('/fulfillment/orders')->assertOk()->assertDontSee('عنوان خاص')->assertDontSee('+963912345678')->assertDontSee('customer');
        $this->handoff()->assertForbidden();$this->deliver()->assertForbidden();
    }

    public function test_cross_mall_officer_cannot_operate_or_read_cash_and_recipient_details(): void
    {
        $this->packed();$this->handoff()->assertOk();$this->deliver()->assertOk();
        $mall = Mall::create(['name' => 'مول آخر', 'slug' => 'other', 'city' => 'حلب', 'status' => 'active']);$actor = $this->admin('officer', $mall);
        app(EnableTwoFactorAuthentication::class)($actor);$actor->forceFill(['two_factor_confirmed_at' => now()])->save();$this->signOfficer($actor);
        $this->getJson('/fulfillment/orders')->assertOk()->assertJsonCount(0, 'orders')->assertDontSee('محمود المستلم');
        $this->handoff()->assertNotFound();$this->deliver()->assertNotFound();
    }

    public function test_guest_unverified_enrolled_and_revoked_officer_sessions_cannot_take_cash(): void
    {
        $this->packed();Auth::guard('admin')->logout();$this->deliver()->assertUnauthorized();
        $actor = $this->admin('officer');app(EnableTwoFactorAuthentication::class)($actor);$actor->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->signOfficer($actor);$this->withSession(['nexora.two_factor.admin' => null]);$this->deliver()->assertUnauthorized();
        $this->signOfficer();$this->officer->increment('version');$this->deliver()->assertUnauthorized();$this->assertDatabaseCount('order_cash_receipts', 0);
    }

    public function test_customer_has_no_cancellation_endpoint_button_or_ability_even_before_preparation(): void
    {
        $this->actingAs($this->customer, 'web');
        $this->assertFalse(\Illuminate\Support\Facades\Gate::forUser($this->customer)->allows('order.cancel'));
        $this->postJson('/customer/purchases/'.$this->order->reference.'/cancel', ['version' => 1, 'reason' => 'غيرت رأيي'])->assertNotFound();
        $this->getJson('/customer/purchases')->assertOk()->assertJsonPath('orders.0.canCancel', false);
        $this->get('/customer/orders.html')->assertOk()->assertDontSee('data-cancel-order');$this->assertReservations('held', 8, 2);
    }

    public function test_manager_cancels_with_reason_once_and_records_actor_without_returning_items_to_cart(): void
    {
        $this->signManager();$this->cancel()->assertOk()->assertJsonPath('replayed', false)->assertJsonPath('orders.0.cancelled', true)->assertJsonPath('orders.0.canCancel', false);
        $this->cancel(['version' => 1])->assertOk()->assertJsonPath('replayed', true);$this->cancel(['reason' => 'سبب مختلف'])->assertConflict();
        $this->assertReservations('released', 10, 0);$this->assertSame([7, 7], $this->order->subOrders()->pluck('status')->all());
        $this->assertSame('cancelled', $this->order->fresh()->payment_status);$this->assertSame($this->manager->id, $this->order->fresh()->cancelled_by_admin_id);
        $this->assertSame(1, OrderEvent::where('action', 'cancelled')->count());$this->assertDatabaseCount('cart_items', 0);$this->assertDatabaseCount('order_cash_receipts', 0);
    }

    public function test_manager_may_cancel_assembled_order_but_no_old_qr_or_assembly_can_revive_it(): void
    {
        $this->packed();$this->branches[0]->forceFill(['collection_nonce' => Str::random(64)])->save();$this->signManager();$this->cancel()->assertOk();
        $this->assertNull($this->branches[0]->fresh()->collection_nonce);$this->assertDatabaseCount('fulfillment_receipts', 2);
        $this->signOfficer();$this->postJson('/fulfillment/orders/'.$this->order->reference.'/assemble', ['version' => 1])->assertConflict();
        $this->handoff()->assertConflict();$this->deliver()->assertConflict();$this->assertReservations('released', 10, 0);
        $this->getJson('/fulfillment/orders')->assertOk()->assertJsonPath('orders.0.cancelled', true)->assertDontSee('عنوان خاص');
    }

    public function test_manager_cannot_cancel_after_pickup_readiness_dispatch_or_delivery(): void
    {
        $this->packed();$this->handoff()->assertOk();$this->signManager();$this->cancel()->assertConflict();
        $this->signOfficer();$this->deliver()->assertOk();$this->signManager();$this->cancel()->assertConflict();$this->assertReservations('consumed', 8, 0);
    }

    public function test_cancel_rejects_stale_version_missing_reason_and_injected_fields_without_releasing_stock(): void
    {
        $this->order->forceFill(['version' => 2])->save();$this->signManager();$this->cancel(['version' => 1])->assertConflict();
        foreach ([['reason' => ''], ['reason' => ['bad']], ['reason' => str_repeat('x', 1001)], ['admin_id' => 9], ['refund' => '21.20']] as $invalid) {$this->cancel($invalid)->assertUnprocessable();}
        $this->assertReservations('held', 8, 2);$this->assertSame(0, $this->order->fresh()->status);
    }

    public function test_cancellation_permission_and_mall_scope_are_independent_of_order_read_permission(): void
    {
        $mall = Mall::create(['name' => 'آخر', 'slug' => 'other', 'city' => 'حلب', 'status' => 'active']);$other = $this->admin('mall_manager', $mall);$this->signManager($other);
        $this->cancel()->assertNotFound();$this->signManager();
        Role::where('name', 'mall_manager')->first()->abilities()->where('ability', 'order.cancel')->update(['type' => 'deny']);
        $this->getJson('/admin/dashboard/orders')->assertOk()->assertJsonPath('orders.0.canCancel', false);$this->cancel()->assertForbidden();$this->assertReservations('held', 8, 2);
    }

    public function test_cancel_audit_failure_rolls_back_every_released_quantity_and_state(): void
    {
        $this->signManager();OrderEvent::creating(fn () => throw new \RuntimeException('audit unavailable'));
        try {$this->cancel()->assertStatus(500);} finally {OrderEvent::flushEventListeners();}
        $this->assertReservations('held', 8, 2);$this->assertNull($this->order->fresh()->cancelled_at);$this->assertSame([0, 0], $this->order->subOrders()->pluck('status')->all());
    }

    public function test_option_stock_is_restored_on_cancel_without_reactivating_deleted_product_or_retired_variant(): void
    {
        $product = $this->products[0];$variant = $product->variants()->create(['variant_key' => 'size:m', 'size' => 'M', 'stock' => 8, 'active' => false]);
        $variant->forceFill(['reserved_stock' => 2])->save();$this->branches[0]->items()->first()->forceFill(['product_variant_id' => $variant->id])->save();
        $product->delete();$this->signManager();$this->cancel()->assertOk();
        $this->assertSame(10, $variant->fresh()->stock);$this->assertSame(0, $variant->fresh()->reserved_stock);$this->assertFalse($variant->fresh()->active);
        $this->assertTrue($product->fresh()->trashed());$this->assertReservations('released', 10, 0);
    }

    public function test_option_reservations_are_consumed_at_delivery_without_adding_stock_back(): void
    {
        $variant = $this->products[0]->variants()->create(['variant_key' => 'size:m', 'size' => 'M', 'stock' => 8, 'active' => true]);
        $variant->forceFill(['reserved_stock' => 2])->save();$this->branches[0]->items()->first()->forceFill(['product_variant_id' => $variant->id])->save();
        $this->packed();$this->handoff()->assertOk();$this->deliver()->assertOk();
        $this->assertSame(8, $variant->fresh()->stock);$this->assertSame(0, $variant->fresh()->reserved_stock);$this->assertReservations('consumed', 8, 0);
    }

    public function test_insufficient_variant_reservation_rolls_back_cancellation_including_all_product_updates(): void
    {
        $variant = $this->products[1]->variants()->create(['variant_key' => 'size:m', 'size' => 'M', 'stock' => 8, 'active' => true]);
        $variant->forceFill(['reserved_stock' => 1])->save();$this->branches[1]->items()->first()->forceFill(['product_variant_id' => $variant->id])->save();
        $this->signManager();$this->cancel()->assertConflict();$this->assertReservations('held', 8, 2);$this->assertNull($this->order->fresh()->cancelled_at);
    }

    public function test_customer_can_read_only_their_cash_receipt_and_history_after_catalog_changes(): void
    {
        $this->packed();$this->handoff()->assertOk();$this->deliver()->assertOk();$this->products[0]->delete();$this->actingAs($this->customer, 'web');
        $this->getJson('/customer/purchases')->assertOk()->assertJsonPath('orders.0.payment.amount', '21.20')->assertJsonPath('orders.0.payment.receiver', 'محمود المستلم');
        $other = User::create(['name' => 'آخر', 'email' => 'other@example.test', 'password' => 'Private-password-123', 'status' => 'active']);$other->roles()->sync([Role::where('name', 'customer')->value('id')]);
        $this->actingAs($other, 'web');$this->getJson('/customer/purchases')->assertOk()->assertJsonCount(0, 'orders')->assertDontSee('محمود المستلم');
    }
}
