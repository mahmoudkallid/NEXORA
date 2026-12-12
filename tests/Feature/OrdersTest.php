<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Mall;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;
use Tests\TestCase;

class OrdersTest extends TestCase
{
    use RefreshDatabase;

    private Mall $mall;
    private Store $store;
    private Product $product;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
        $this->mall = Mall::create(['name' => 'مول الحمرا', 'slug' => 'hamra', 'city' => 'حلب', 'status' => 'active']);
        $this->store = $this->store($this->mall, 'first');
        $this->product = $this->product($this->store);
        $this->customer = $this->actor('customer');
        $this->actingAs($this->customer, 'web');
    }

    private function actor(string $role, ?Store $store = null): User
    {
        $user = User::create(['name' => 'محمود الاختبار', 'email' => Str::uuid().'@example.test',
            'password' => 'Private-password-123', 'status' => 'active', 'store_id' => $store?->id]);
        $user->roles()->sync([Role::where('name', $role)->value('id')]);
        return $user;
    }

    private function manager(?Mall $mall = null): Admin
    {
        $admin = Admin::create(['name' => 'مدير المول', 'email' => Str::uuid().'@example.test',
            'password' => 'Private-password-123', 'status' => 'active', 'mall_id' => ($mall ?? $this->mall)->id]);
        $admin->roles()->sync([Role::where('name', 'mall_manager')->value('id')]);
        return $admin;
    }

    private function store(Mall $mall, string $slug): Store
    {
        return $mall->stores()->create(['name' => 'متجر '.$slug, 'slug' => $slug, 'category' => 'fashion', 'status' => 'active']);
    }

    private function product(Store $store): Product
    {
        $p = $store->products()->create(['name' => 'منتج تاريخي', 'category' => 'ملابس', 'price' => '89.10', 'status' => 'active']);
        $p->forceFill(['stock' => 8])->save();
        return $p;
    }

    private function state(): array
    {
        return $this->getJson('/customer/shopping-state')->assertOk()->json('state');
    }

    private function add(?Product $product = null, int $quantity = 1, array $selection = []): array
    {
        $s = $this->state();
        return $this->postJson('/customer/cart/items', $selection + ['context' => $s['context'], 'version' => $s['version'],
            'product_id' => ($product ?? $this->product)->id, 'quantity' => $quantity])->assertOk()->json('state');
    }

    private function quote(string $method = 'pickup', ?int $mall = null): array
    {
        $s = $this->state();
        return $this->postJson('/customer/checkout/quote', ['context' => $s['context'], 'version' => $s['version'],
            'mall_id' => $mall ?? $this->mall->id, 'method' => $method])->assertOk()->json('quote');
    }

    private function fields(array $quote, array $changes = []): array
    {
        return array_replace(['quote' => $quote['token'], 'token' => (string) Str::uuid(), 'method' => $quote['method'],
            'name' => 'محمود الزبون', 'phone' => '+963 912-345-678', 'city' => 'حلب', 'area' => 'الفرقان',
            'address' => 'عنوان التوصيل بالتفصيل', 'notes' => 'ملاحظة محفوظة'], $changes);
    }

    private function purchase(array $changes = []): array
    {
        $this->add();
        return $this->postJson('/customer/purchases', $this->fields($this->quote(), $changes))->assertCreated()->json('order');
    }

    public function test_checkout_creates_exact_money_snapshots_and_reserves_stock_atomically(): void
    {
        $this->add(quantity: 3);
        $q = $this->quote('delivery');
        $this->assertSame('267.30', $q['itemsTotal']);
        $this->assertSame('1.00', $q['delivery']);
        $o = $this->postJson('/customer/purchases', $this->fields($q))->assertCreated()->assertJsonPath('replayed', false)
            ->assertJsonPath('order.total', '268.30')->assertJsonPath('order.paymentStatus', 'unpaid')->json('order');
        $this->assertSame('cash_on_delivery', $o['paymentMethod']);
        $this->assertSame(5, $this->product->fresh()->stock);
        $this->assertSame(3, $this->product->fresh()->reserved_stock);
        $this->assertSame(0, $this->state()['count']);
        $this->assertDatabaseHas('order_items', ['name' => 'منتج تاريخي', 'unit_price' => '89.10', 'quantity' => 3, 'reservation_status' => 'held']);
        $this->assertDatabaseHas('order_events', ['action' => 'created', 'user_id' => $this->customer->id]);
        $this->assertStringNotContainsString('checkout_token', json_encode($o));
        $this->assertStringNotContainsString('request_hash', json_encode($o));
    }

    public function test_single_mall_order_splits_by_store_and_preserves_other_mall_cart(): void
    {
        $second = $this->product($this->store($this->mall, 'second'));
        $other = Mall::create(['name' => 'مول ثان', 'slug' => 'other', 'city' => 'دمشق', 'status' => 'active']);
        $foreign = $this->product($this->store($other, 'other'));
        $this->add();$this->add($second, 2);$this->add($foreign, 3);
        $s = $this->state();
        $this->postJson('/customer/checkout/quote', ['context' => $s['context'], 'version' => $s['version'], 'method' => 'pickup'])->assertUnprocessable();
        $q = $this->quote();
        $o = $this->postJson('/customer/purchases', $this->fields($q))->assertCreated()->assertJsonCount(2, 'order.subOrders')->json('order');
        $this->assertSame('267.30', $o['total']);
        $this->assertSame('0.00', $o['delivery']);
        $this->assertSame(3, $this->state()['count']);
        $this->assertSame(8, $foreign->fresh()->stock);
        $this->assertSame(0, $foreign->fresh()->reserved_stock);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_replayed_confirmation_never_reserves_twice_even_after_expiry_or_cart_changes(): void
    {
        $this->add();$fields = $this->fields($this->quote());
        $first = $this->postJson('/customer/purchases', $fields)->assertCreated()->json('order.id');
        $this->add(quantity: 2);$this->travel(20)->minutes();
        $this->postJson('/customer/purchases', $fields)->assertOk()->assertJsonPath('replayed', true)->assertJsonPath('order.id', $first);
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(7, $this->product->fresh()->stock);
        $this->assertSame(2, $this->state()['count']);
        $this->getJson('/customer/purchases/by-token/'.$fields['token'])->assertOk()->assertJsonPath('order.id', $first);
        $this->postJson('/customer/purchases', array_replace($fields, ['name' => 'زبون آخر']))->assertConflict();
    }

    public function test_two_customer_quotes_for_last_piece_cannot_both_succeed(): void
    {
        $this->product->forceFill(['stock' => 1])->save();$this->add();$one = $this->fields($this->quote());
        $other = $this->actor('customer');$this->actingAs($other, 'web');$this->add();$two = $this->fields($this->quote());
        $this->actingAs($this->customer, 'web');$this->postJson('/customer/purchases', $one)->assertCreated();
        $this->actingAs($other, 'web');$this->postJson('/customer/purchases', $two)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(0, $this->product->fresh()->stock);
        $this->assertSame(1, $this->product->fresh()->reserved_stock);
    }

    public function test_changed_prices_fees_and_cart_require_a_new_explicit_review(): void
    {
        $this->add();$fields = $this->fields($this->quote('delivery'));
        $this->product->forceFill(['price' => '90.20', 'version' => 2])->save();
        $this->postJson('/customer/purchases', $fields)->assertConflict();
        $fields = $this->fields($this->quote('delivery'));
        $this->mall->forceFill(['delivery_fee' => '2.50', 'version' => 2])->save();
        $this->postJson('/customer/purchases', $fields)->assertConflict();
        $fields = $this->fields($this->quote('delivery'));$this->add();
        $this->postJson('/customer/purchases', $fields)->assertConflict();
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(8, $this->product->fresh()->stock);
    }

    public function test_expired_tampered_and_foreign_quotes_cannot_create_orders(): void
    {
        $this->add();$fields = $this->fields($this->quote());
        $this->postJson('/customer/purchases', array_replace($fields, ['quote' => 'tampered']))->assertUnprocessable();
        $this->actingAs($this->actor('customer'), 'web');
        $this->postJson('/customer/purchases', $fields)->assertUnprocessable();
        $this->actingAs($this->customer, 'web');$this->travel(11)->minutes();
        $this->postJson('/customer/purchases', $fields)->assertConflict();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_client_cannot_supply_money_identity_status_or_another_delivery_method(): void
    {
        $this->add();$fields = $this->fields($this->quote());
        foreach (['user_id' => 7, 'store_id' => 7, 'items' => [['quantity' => 99]], 'price' => '0.01',
            'total' => '0.01', 'delivery_fee' => '0', 'payment_status' => 'paid', 'status' => 6] as $key => $value) {
            $this->postJson('/customer/purchases', $fields + [$key => $value])->assertUnprocessable();
        }
        $this->postJson('/customer/purchases', array_replace($fields, ['method' => 'delivery']))->assertConflict();
        $this->postJson('/customer/purchases', array_replace($fields, ['phone' => ['bad']]))->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_contact_validation_and_arabic_digits_and_free_pickup(): void
    {
        $this->add();$fields = $this->fields($this->quote('delivery'));
        foreach (['name' => 'اسم', 'phone' => 'abc', 'city' => '', 'area' => '', 'address' => ''] as $key => $value) {
            $this->postJson('/customer/purchases', array_replace($fields, [$key => $value]))->assertUnprocessable();
        }
        $fields = $this->fields($this->quote(), ['phone' => '+٩٦٣ (٩١٢) ٣٤٥-٦٧٨']);
        $this->postJson('/customer/purchases', $fields)->assertCreated()->assertJsonPath('order.customer.phone', '+963912345678')
            ->assertJsonPath('order.customer.address', '')->assertJsonPath('order.delivery', '0.00');
    }

    public function test_failed_event_rolls_back_order_stock_reservations_and_cart_together(): void
    {
        $this->add(quantity: 2);$fields = $this->fields($this->quote());
        OrderEvent::creating(fn () => throw new \RuntimeException('Simulated event failure'));
        try {$this->postJson('/customer/purchases', $fields)->assertStatus(500);}
        finally {OrderEvent::flushEventListeners();}
        $this->assertDatabaseCount('orders', 0);$this->assertDatabaseCount('sub_orders', 0);$this->assertDatabaseCount('order_items', 0);
        $this->assertSame(8, $this->product->fresh()->stock);$this->assertSame(0, $this->product->fresh()->reserved_stock);
        $this->assertSame(2, $this->state()['count']);
    }

    public function test_option_quantities_are_reserved_and_reserved_options_cannot_be_removed(): void
    {
        $this->product->syncOptions([['name' => 'أحمر', 'hex' => '#ff0000']], ['S', 'M'], 8);$this->product->save();
        $color = $this->product->colors()->first()->public_key;
        $this->add(quantity: 4, selection: ['color' => $color, 'size' => 'S']);
        $this->add(quantity: 2, selection: ['color' => $color, 'size' => 'M']);
        $this->postJson('/customer/purchases', $this->fields($this->quote()))->assertCreated();
        $p = $this->product->fresh();
        $this->assertSame(2, $p->stock);$this->assertSame(6, $p->reserved_stock);
        $this->assertSame([0, 2], $p->variants->pluck('stock')->all());
        $this->assertSame([4, 2], $p->variants->pluck('reserved_stock')->all());
        $this->actingAs($this->actor('vendor', $this->store), 'web');
        $this->putJson('/user/products/'.$p->id, ['version' => $p->version, 'name' => $p->name, 'category' => $p->category,
            'price' => $p->price, 'stock' => $p->stock, 'state' => 'active', 'colors' => [], 'sizes' => []])->assertUnprocessable();
    }

    public function test_customer_history_survives_catalog_edits_and_deletion_and_is_private(): void
    {
        $o = $this->purchase();
        $this->product->update(['name' => 'اسم جديد', 'price' => '100.00', 'status' => 'inactive']);$this->product->delete();
        $this->store->update(['name' => 'اسم المتجر الجديد']);$this->mall->update(['name' => 'اسم المول الجديد']);
        $this->getJson('/customer/purchases/'.$o['id'])->assertOk()->assertJsonPath('order.subOrders.0.items.0.name', 'منتج تاريخي')
            ->assertJsonPath('order.subOrders.0.items.0.price', '89.10')->assertJsonPath('order.subOrders.0.mallName', 'مول الحمرا');
        foreach (['orders', 'tracking', 'success'] as $page) {$this->get('/customer/'.$page.'.html?id='.$o['id'])->assertOk();}
        $this->actingAs($this->actor('customer'), 'web');
        $this->getJson('/customer/purchases')->assertOk()->assertJsonCount(0, 'orders');
        $this->getJson('/customer/purchases/'.$o['id'])->assertNotFound();
        $this->get('/customer/orders.html?id='.$o['id'])->assertNotFound();
    }

    public function test_historical_photo_is_retained_on_product_image_edit_and_scoped_to_order_participants(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
        Storage::disk('local')->put('products/history.png', $png);
        $this->product->forceFill(['image_path' => 'products/history.png'])->save();$o = $this->purchase();
        $url = $o['subOrders'][0]['items'][0]['image'];
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $vendor = $this->actor('vendor', $this->store);$this->actingAs($vendor, 'web');
        $p = $this->product->fresh();
        $this->post('/user/products/'.$p->id, ['_method' => 'PUT', 'version' => $p->version, 'name' => $p->name,
            'category' => $p->category, 'price' => $p->price, 'stock' => $p->stock, 'state' => 'active',
            'colors' => '[]', 'sizes' => '[]', 'photo' => UploadedFile::fake()->createWithContent('new.png', $png)], ['Accept' => 'application/json'])->assertOk();
        Storage::disk('local')->assertExists('products/history.png');
        $sub = $this->getJson('/user/sub-orders')->assertOk()->json('orders.0');
        $this->get($sub['items'][0]['image'])->assertOk();
        $this->get($url)->assertForbidden();
        $this->actingAs($this->actor('customer'), 'web');$this->get($url)->assertNotFound();
        $this->product->delete();$this->actingAs($this->customer, 'web');$this->get($url)->assertOk();
    }

    public function test_customer_orders_paginate_and_foreign_recovery_token_does_not_leak(): void
    {
        for ($i = 0; $i < 23; $i++) {
            $this->customer->orders()->create(['reference' => 'NX-'.Str::ulid(), 'checkout_token' => Str::uuid(), 'request_hash' => str_repeat('a', 64),
                'currency' => 'USD', 'method' => 'pickup', 'payment_method' => 'cash_on_delivery', 'customer_name' => 'زبون الاختبار',
                'customer_phone' => '12345678', 'customer_city' => 'حلب', 'customer_area' => 'حلب', 'items_total' => '1', 'delivery_fee' => '0', 'total' => '1']);
        }
        $this->getJson('/customer/purchases')->assertOk()->assertJsonCount(20, 'orders')->assertJsonPath('pagination.total', 23);
        $this->getJson('/customer/purchases?page=2')->assertOk()->assertJsonCount(3, 'orders');
        $token = Order::first()->checkout_token;
        $this->actingAs($this->actor('customer'), 'web');$this->getJson('/customer/purchases/by-token/'.$token)->assertNotFound();
    }

    public function test_vendor_prepares_only_own_branch_and_parent_waits_for_all_stores(): void
    {
        $second = $this->store($this->mall, 'second');$p = $this->product($second);
        $this->add();$this->add($p);$this->postJson('/customer/purchases', $this->fields($this->quote()))->assertCreated();
        $order = Order::first();$subs = $order->subOrders;
        $this->actingAs($this->actor('vendor', $this->store), 'web');
        $g = $this->getJson('/user/sub-orders')->assertOk()->assertJsonCount(1, 'orders')->json('orders.0');
        $this->assertArrayNotHasKey('phone', $g);$this->assertArrayNotHasKey('subOrders', $g);$this->assertArrayNotHasKey('address', $g);
        $this->getJson('/user/sub-orders/'.$subs[1]->reference)->assertNotFound();
        $this->patchJson('/user/sub-orders/'.$subs[1]->reference.'/advance', ['version' => 1, 'next' => 1])->assertNotFound();
        $url = '/user/sub-orders/'.$g['id'].'/advance';
        $this->patchJson($url, ['version' => 1, 'next' => 3])->assertConflict();
        $this->patchJson($url, ['version' => 1, 'next' => 1])->assertOk();
        $this->patchJson($url, ['version' => 1, 'next' => 1])->assertConflict();
        $this->patchJson($url, ['version' => 2, 'next' => 2])->assertOk();
        $this->patchJson($url, ['version' => 3, 'next' => 3])->assertOk();
        $this->patchJson($url, ['version' => 4, 'next' => 4])->assertUnprocessable();
        $this->assertSame(0, $order->fresh()->status);
        $this->actingAs($this->actor('vendor', $second), 'web');
        for ($next = 1; $next <= 3; $next++) {
            $this->patchJson('/user/sub-orders/'.$subs[1]->reference.'/advance', ['version' => $next, 'next' => $next])->assertOk();
            $this->assertSame($next, $order->fresh()->status);
        }
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame(1, $this->product->fresh()->reserved_stock);
        $this->assertDatabaseCount('order_events', 7);
    }

    public function test_manager_sets_only_own_mall_fee_and_historic_order_keeps_old_fee(): void
    {
        $this->add();$o = $this->postJson('/customer/purchases', $this->fields($this->quote('delivery')))->assertCreated()->json('order');
        $this->actingAs($this->manager(), 'admin');
        $this->getJson('/admin/dashboard/order-settings')->assertOk()->assertSee('delivery_fee');
        $this->patchJson('/admin/dashboard/order-settings', ['version' => 0, 'delivery_fee' => '2.75'])->assertOk();
        $this->assertSame('2.75', $this->mall->fresh()->delivery_fee);
        $this->assertSame('1.00', Order::first()->delivery_fee);
        $this->patchJson('/admin/dashboard/order-settings', ['version' => 0, 'delivery_fee' => '4'])->assertConflict();
        $this->patchJson('/admin/dashboard/order-settings', ['version' => 1, 'delivery_fee' => '4', 'mall_id' => 999])->assertUnprocessable();
        foreach (['-1', '1.001', 'NaN', '1000001'] as $fee) {
            $this->patchJson('/admin/dashboard/order-settings', ['version' => 1, 'delivery_fee' => $fee])->assertUnprocessable();
        }
        $this->getJson('/admin/dashboard/orders')->assertOk()->assertJsonPath('orders.0.id', $o['id']);
        $other = Mall::create(['name' => 'مول آخر', 'slug' => 'other', 'city' => 'حلب', 'status' => 'active']);
        $this->actingAs($this->manager($other), 'admin');
        $this->getJson('/admin/dashboard/orders')->assertOk()->assertJsonCount(0, 'orders');
        Auth::guard('admin')->logout();$this->actingAs($this->customer, 'web');$this->add();
        $this->assertSame('2.75', $this->quote('delivery')['delivery']);
        $this->assertSame('0.00', $this->quote()['delivery']);
    }

    public function test_permissions_and_enabled_two_factor_protect_order_operations(): void
    {
        $this->add();$fields = $this->fields($this->quote());
        app(EnableTwoFactorAuthentication::class)($this->customer);
        $this->customer->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->postJson('/customer/purchases', $fields)->assertUnauthorized();
        $this->getJson('/customer/purchases')->assertUnauthorized();
        $this->actingAs($this->customer, 'web');
        $this->withSession(['nexora.two_factor.web' => (string) $this->customer->id]);
        $this->postJson('/customer/purchases', $fields)->assertCreated();
        $this->actingAs($this->actor('vendor', $this->store), 'web');
        $this->getJson('/customer/purchases')->assertForbidden();
        Role::where('name', 'vendor')->first()->abilities()->where('ability', 'suborder.prepare')->update(['type' => 'deny']);
        $g = $this->getJson('/user/sub-orders')->assertOk()->json('orders.0');
        $this->patchJson('/user/sub-orders/'.$g['id'].'/advance', ['version' => 1, 'next' => 1])->assertForbidden();
    }

    public function test_guests_and_denied_customer_abilities_cannot_checkout_or_read_history(): void
    {
        $this->add();$fields = $this->fields($this->quote());
        Auth::guard('web')->logout();
        $this->postJson('/customer/purchases', $fields)->assertUnauthorized();
        $this->getJson('/customer/purchases')->assertUnauthorized();
        $this->actingAs($this->customer, 'web');
        Role::where('name', 'customer')->first()->abilities()->where('ability', 'checkout.create')->update(['type' => 'deny']);
        $this->postJson('/customer/purchases', $fields)->assertForbidden();
        $this->get('/customer/checkout.html')->assertForbidden();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_quote_reconciliation_commits_the_corrected_cart_without_creating_an_order(): void
    {
        $s = $this->add(quantity: 7);$this->product->forceFill(['stock' => 2])->save();
        $this->postJson('/customer/checkout/quote', ['context' => $s['context'], 'version' => $s['version'], 'method' => 'pickup'])
            ->assertConflict()->assertJsonPath('state.count', 2);
        $this->assertSame(2, $this->state()['count']);
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame('178.20', $this->quote()['total']);
    }

    public function test_paused_or_deleted_ancestors_cannot_be_ordered_from_a_previously_valid_quote(): void
    {
        $this->add();$fields = $this->fields($this->quote());
        $this->store->update(['status' => 'inactive']);$this->postJson('/customer/purchases', $fields)->assertUnprocessable();
        $this->store->update(['status' => 'active']);$this->mall->update(['status' => 'inactive']);
        $this->postJson('/customer/purchases', $fields)->assertUnprocessable();
        $this->mall->update(['status' => 'active']);$this->product->delete();
        $this->postJson('/customer/purchases', $fields)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);$this->assertDatabaseCount('cart_items', 1);
        $this->assertSame(0, $this->product->fresh()->reserved_stock);
    }

    public function test_preparation_and_fee_permissions_are_enforced_independently_of_read_access(): void
    {
        $this->purchase();$vendor = $this->actor('vendor', $this->store);$this->actingAs($vendor, 'web');
        $g = $this->getJson('/user/sub-orders')->assertOk()->json('orders.0');
        $this->patchJson('/user/sub-orders/'.$g['id'].'/advance', ['version' => 1, 'next' => 1, 'store_id' => 999])->assertUnprocessable();
        $vendor->update(['status' => 'inactive']);$this->getJson('/user/sub-orders')->assertForbidden();
        $this->actingAs($this->manager(), 'admin');
        Role::where('name', 'mall_manager')->first()->abilities()->where('ability', 'order.configure')->update(['type' => 'deny']);
        $this->getJson('/admin/dashboard/orders')->assertOk();
        $this->getJson('/admin/dashboard/order-settings')->assertForbidden();
        $this->patchJson('/admin/dashboard/order-settings', ['version' => 0, 'delivery_fee' => '9.00'])->assertForbidden();
        $this->assertNull($this->mall->fresh()->delivery_fee);
    }
}
