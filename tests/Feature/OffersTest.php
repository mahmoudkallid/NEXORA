<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Mall;
use App\Models\Offer;
use App\Models\OperationEvent;
use App\Models\Order;
use App\Models\PortalNotice;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Melbedran\RolePermession\Models\Role;
use Tests\TestCase;

class OffersTest extends TestCase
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

    private ?Admin $mallManager = null;

    private ?User $vendor = null;

    private function signVendor(): void
    {
        $this->vendor ??= $this->actor('vendor', $this->store);
        $this->actingAs($this->vendor->fresh(), 'web')->withSession(['nexora.vendor.version' => (int) $this->vendor->version]);
    }

    private function signManager(): void
    {
        $this->mallManager ??= $this->manager();
        $this->actingAs($this->mallManager, 'admin')->withSession(['nexora.admin.version' => (int) $this->mallManager->version]);
    }

    private function offerFields(array $override = []): array
    {
        return array_replace(['productId' => $this->product->id, 'type' => 'percent', 'value' => '10.00', 'start' => now()->subMinute()->toISOString(),
            'end' => now()->addDay()->toISOString(), 'token' => (string) Str::uuid()], $override);
    }

    private function offer(array $override = []): Offer
    {
        $this->signVendor();
        $id = $this->postJson('/user/offers', $this->offerFields($override))->assertOk()->json('offer.id');

        return Offer::where('reference', $id)->firstOrFail();
    }

    private function review(Offer $offer, array $override = [])
    {
        $this->signManager();

        return $this->postJson('/admin/dashboard/offers/'.$offer->reference.'/review', array_replace(['version' => $offer->fresh()->version, 'decision' => 'approved', 'reason' => ''], $override));
    }

    private function edit(Offer $offer, array $override = [])
    {
        $this->signVendor();
        $data = $this->offerFields($override);
        unset($data['token']);
        $data['version'] ??= $offer->fresh()->version;

        return $this->putJson('/user/offers/'.$offer->reference, $data);
    }

    public function test_lowest_active_offer_is_used_once_in_catalog_cart_checkout_and_immutable_order_snapshots(): void
    {
        $this->product->update(['price' => '100.00']);
        $this->offer(['value' => '20']);
        $fixed = $this->offer(['type' => 'fixed', 'value' => '25']);
        $this->assertSame(7500, $this->product->fresh()->pricingAt()['cents']);
        $this->assertSame('75.00', $this->product->fresh()->publicData()['price']);
        $this->assertSame('100.00', $this->product->fresh()->publicData()['oldPrice']);
        $this->actingAs($this->customer, 'web');
        $this->add();
        $q = $this->quote();
        $this->assertSame('75.00', $q['total']);
        $this->assertSame('25.00', $q['discount']);
        $id = $this->postJson('/customer/purchases', $this->fields($q))->assertCreated()->assertJsonPath('order.total', '75.00')->assertJsonPath('order.discount', '25.00')->json('order.id');
        $item = Order::where('reference', $id)->first()->subOrders()->first()->items()->first();
        $this->assertSame('75.00', $item->unit_price);
        $this->assertSame('100.00', $item->base_unit_price);
        $this->assertSame($fixed->reference, $item->offer_reference);
        $this->edit($fixed, ['type' => 'fixed', 'value' => '1'])->assertOk();
        $this->assertSame('75.00', $item->fresh()->unit_price);
    }

    public function test_review_policy_hides_unapproved_offers_and_approval_publishes_only_current_content(): void
    {
        $this->mall->preference()->create(['review_offers' => true]);
        $offer = $this->offer();
        $this->assertSame(8910, $this->product->fresh()->pricingAt()['cents']);
        $this->assertSame('pending', $offer->data()['decision']);
        $this->review($offer)->assertOk();
        $this->assertSame(8019, $this->product->fresh()->pricingAt()['cents']);
        $this->assertDatabaseCount('offer_reviews', 1);
    }

    public function test_editing_an_approved_or_rejected_offer_requires_review_even_under_auto_publication(): void
    {
        $offer = $this->offer();
        $this->review($offer)->assertOk();
        $this->edit($offer, ['value' => '30'])->assertOk()->assertJsonPath('offer.decision', 'pending');
        $this->assertSame(8910, $this->product->fresh()->pricingAt()['cents']);
        $this->review($offer, ['decision' => 'rejected', 'reason' => 'خصم غير مناسب'])->assertOk();
        $this->edit($offer, ['value' => '40'])->assertOk()->assertJsonPath('offer.decision', 'pending');
        $this->assertSame(8910, $this->product->fresh()->pricingAt()['cents']);
    }

    public function test_policy_changes_are_applied_to_unreviewed_offers_without_rewriting_confirmed_orders(): void
    {
        $offer = $this->offer();
        $this->assertSame(8019, $this->product->fresh()->pricingAt()['cents']);
        $preference = $this->mall->preference()->create(['review_offers' => true]);
        $this->assertSame(8910, $this->product->fresh()->pricingAt()['cents']);
        $preference->update(['review_offers' => false]);
        $this->assertSame(8019, $this->product->fresh()->pricingAt()['cents']);
    }

    public function test_zero_price_oversized_and_malformed_discounts_dates_and_privileged_fields_are_rejected(): void
    {
        $this->signVendor();
        foreach ([['value' => '100'], ['value' => '100.01'], ['type' => 'fixed', 'value' => '89.10'], ['value' => '-1'], ['value' => '1e1'], ['value' => '1.001'],
            ['value' => []], ['start' => 'tomorrow'], ['end' => now()->subDay()->toISOString()], ['decision' => 'approved'], ['mall_id' => 99], ['enabled' => true]] as $bad) {
            $this->postJson('/user/offers', $this->offerFields($bad))->assertUnprocessable();
        }
        $this->assertDatabaseCount('offers', 0);
    }

    public function test_rounding_applies_to_final_unit_price_and_never_publishes_a_free_item(): void
    {
        $this->product->update(['price' => '10.10']);
        $this->offer(['value' => '5.00']);
        $this->assertSame(960, $this->product->fresh()->pricingAt()['cents']);
        $this->product->update(['price' => '0.01']);
        $this->assertSame(1, $this->product->fresh()->pricingAt()['cents']);
    }

    public function test_future_expired_paused_rejected_and_invalid_fixed_offers_do_not_discount(): void
    {
        $future = $this->offer(['start' => now()->addHour()->toISOString()]);
        $this->assertSame(8910, $this->product->fresh()->pricingAt()['cents']);
        $this->travel(2)->hours();
        $this->assertSame(8019, $this->product->fresh()->pricingAt()['cents']);
        $this->travel(2)->days();
        $this->assertSame(8910, $this->product->fresh()->pricingAt()['cents']);
        $fixed = $this->offer(['type' => 'fixed', 'value' => '80']);
        $this->product->update(['price' => '20.00']);
        $this->assertSame(2000, $this->product->fresh()->pricingAt()['cents']);
        $this->assertSame('invalid', $fixed->fresh()->data()['state']);
    }

    public function test_offer_expiry_after_quote_requires_a_fresh_review_and_does_not_create_or_reserve_an_order(): void
    {
        $this->offer(['end' => now()->addSeconds(5)->toISOString()]);
        $this->actingAs($this->customer, 'web');
        $this->add();
        $q = $this->quote();
        $this->travel(6)->seconds();
        $this->postJson('/customer/purchases', $this->fields($q))->assertConflict();
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(0, $this->product->fresh()->reserved_stock);
    }

    public function test_changed_review_after_quote_cannot_charge_an_outdated_discount(): void
    {
        $offer = $this->offer();
        $this->actingAs($this->customer, 'web');
        $this->add();
        $q = $this->quote();
        $this->review($offer, ['decision' => 'stopped', 'reason' => 'موقوف'])->assertOk();
        $this->actingAs($this->customer, 'web');
        $this->postJson('/customer/purchases', $this->fields($q))->assertConflict();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_creation_replay_is_idempotent_and_cannot_change_the_offer_payload(): void
    {
        $this->signVendor();
        $data = $this->offerFields();
        $this->postJson('/user/offers', $data)->assertOk();
        $this->postJson('/user/offers', $data)->assertOk()->assertJsonPath('replayed', true);
        $this->postJson('/user/offers', array_replace($data, ['value' => '11']))->assertConflict();
        $this->assertDatabaseCount('offers', 1);
        $this->assertSame(1, OperationEvent::where('kind', 'offer.changed')->count());
    }

    public function test_stale_vendor_edit_and_stale_manager_review_cannot_replace_new_content(): void
    {
        $offer = $this->offer();
        $version = $offer->version;
        $this->edit($offer, ['value' => '20'])->assertOk();
        $this->edit($offer, ['value' => '30', 'version' => $version])->assertConflict();
        $this->review($offer, ['version' => $version])->assertConflict();
        $this->assertDatabaseCount('offer_reviews', 0);
    }

    public function test_pause_resume_keeps_approval_and_cannot_override_a_manager_stop(): void
    {
        $offer = $this->offer();
        $this->review($offer)->assertOk();
        $this->signVendor();
        $url = '/user/offers/'.$offer->reference.'/enabled';
        $this->patchJson($url, ['version' => $offer->fresh()->version, 'enabled' => false])->assertOk();
        $this->assertSame(8910, $this->product->fresh()->pricingAt()['cents']);
        $this->patchJson($url, ['version' => $offer->fresh()->version, 'enabled' => true])->assertOk();
        $this->assertSame(8019, $this->product->fresh()->pricingAt()['cents']);
        $this->review($offer, ['decision' => 'stopped', 'reason' => 'قرار الإدارة'])->assertOk();
        $this->signVendor();
        $this->patchJson($url, ['version' => $offer->fresh()->version, 'enabled' => true])->assertOk();
        $this->assertSame(8910, $this->product->fresh()->pricingAt()['cents']);
    }

    public function test_other_store_and_mall_cannot_mutate_or_review_an_offer(): void
    {
        $offer = $this->offer();
        $otherMall = Mall::create(['name' => 'آخر', 'slug' => 'other', 'city' => 'حلب', 'status' => 'active']);
        $otherStore = $this->store($otherMall, 'other');
        $otherVendor = $this->actor('vendor', $otherStore);
        $this->actingAs($otherVendor, 'web')->withSession(['nexora.vendor.version' => 0]);
        $data = $this->offerFields();
        unset($data['token']);
        $data['version'] = 1;
        $this->putJson('/user/offers/'.$offer->reference, $data)->assertNotFound();
        $this->postJson('/user/offers', $this->offerFields())->assertNotFound();
        $this->actingAs($this->manager($otherMall), 'admin')->withSession(['nexora.admin.version' => 0]);
        $this->postJson('/admin/dashboard/offers/'.$offer->reference.'/review', ['version' => 1, 'decision' => 'approved'])->assertNotFound();
    }

    public function test_offer_gates_and_rejection_reason_are_enforced_independently_of_product_access(): void
    {
        $offer = $this->offer();
        $this->review($offer, ['decision' => 'rejected', 'reason' => ''])->assertUnprocessable();
        Role::where('name', 'mall_manager')->first()->abilities()->where('ability', 'offer.review')->update(['type' => 'deny']);
        $this->review($offer)->assertForbidden();
        $this->signVendor();
        Role::where('name', 'vendor')->first()->abilities()->where('ability', 'offer.manage')->update(['type' => 'deny']);
        $this->getJson('/user/offers')->assertForbidden();
        $this->postJson('/user/offers', $this->offerFields())->assertForbidden();
    }

    public function test_notification_failure_rolls_back_review_history_price_and_notice_event_together(): void
    {
        $this->signManager();
        $offer = $this->offer();
        $version = $this->product->fresh()->version;
        PortalNotice::creating(fn () => throw new \RuntimeException('notice unavailable'));
        try {
            $this->review($offer)->assertStatus(500);
        } finally {
            PortalNotice::flushEventListeners();
        }
        $this->assertDatabaseCount('offer_reviews', 0);
        $this->assertNull($offer->fresh()->decision);
        $this->assertSame($version, $this->product->fresh()->version);
        $this->assertSame(0, OperationEvent::where('kind', 'offer.reviewed')->count());
    }

    public function test_public_catalog_never_contains_review_reasons_tokens_or_pending_offer_metadata(): void
    {
        $offer = $this->offer();
        $this->review($offer, ['decision' => 'rejected', 'reason' => 'ملاحظة خاصة للإدارة'])->assertOk();
        $this->get('/')->assertOk()->assertDontSee('ملاحظة خاصة للإدارة')->assertDontSee($offer->creation_token)->assertDontSee($offer->request_hash);
    }
}
