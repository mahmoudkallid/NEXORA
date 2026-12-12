<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Mall;
use App\Models\Offer;
use App\Models\OperationEvent;
use App\Models\PlatformPreference;
use App\Models\PortalNotice;
use App\Models\Product;
use App\Models\Store;
use App\Models\StorePreference;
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

class OperationsTest extends TestCase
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

    private ?Admin $owner = null;

    private function signOwner(): void
    {
        if (! $this->owner) {
            $this->owner = Admin::create(['name' => 'المالك', 'email' => 'owner@example.test', 'password' => 'Private-password-123', 'status' => 'active']);
            $this->owner->roles()->sync([Role::where('name', 'owner')->value('id')]);
            app(EnableTwoFactorAuthentication::class)($this->owner);
            $this->owner->forceFill(['two_factor_confirmed_at' => now()])->save();
        }
        $this->actingAs($this->owner, 'admin')->withSession(['nexora.two_factor.admin' => (string) $this->owner->id]);
    }

    private function photo(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }

    private function storeFields(array $override = []): array
    {
        return array_replace(['version' => $this->store->fresh()->version, 'name' => 'هوية المتجر', 'category' => 'fashion', 'description' => 'وصف حقيقي',
            'contact' => 'تواصل', 'hours' => '09:00 - 18:00', 'compact' => 'no'], $override);
    }

    private function platformFields(array $override = []): array
    {
        return array_replace(['version' => PlatformPreference::current()->version, 'name' => 'منصة الاختبار', 'contact' => 'رقم المنصة', 'order' => 'activity',
            'showPaused' => true, 'alerts' => false, 'removeLogo' => false], $override);
    }

    private function customerState(string $state, ?int $version = null)
    {
        return $this->patchJson('/owner/customers/'.$this->customer->id.'/state', ['state' => $state, 'version' => $version ?? $this->customer->fresh()->version]);
    }

    public function test_store_identity_preferences_and_private_photos_are_saved_and_publication_gates_apply(): void
    {
        $this->signVendor();
        $fields = $this->storeFields(['logo_file' => $this->photo('logo.png'), 'hero_file' => $this->photo('hero.png')]);
        $this->post('/user/store-settings', $fields + ['_method' => 'PUT'], ['Accept' => 'application/json'])->assertOk();
        $store = $this->store->fresh();
        $preferences = $store->preference;
        $this->assertSame('هوية المتجر', $store->name);
        $this->assertSame('09:00 - 18:00', $preferences->hours);
        $this->assertSame(1, $store->version);
        $this->get('/user/stores/'.$store->id.'/photo/logo')->assertOk();
        $this->get('/catalog/stores/'.$store->id.'/hero')->assertOk();
        $this->assertStringStartsWith('/catalog/stores/', $store->publicData()['hero']);
        $this->assertStringNotContainsString('store-branding', json_encode($store->publicData()));
        $store->update(['status' => 'inactive']);
        $this->get('/catalog/stores/'.$store->id.'/hero')->assertNotFound();
    }

    public function test_empty_optional_store_fields_keep_valid_defaults_and_metadata_does_not_change_unit_or_role(): void
    {
        $this->signVendor();
        $this->putJson('/user/store-settings', $this->storeFields(['contact' => '', 'hours' => '', 'description' => '']))->assertOk();
        $this->assertSame('', $this->store->fresh()->preference->contact);
        $this->assertSame($this->store->mall_id, $this->store->fresh()->mall_id);
        $this->assertSame(['vendor'], $this->vendor->roles()->pluck('name')->all());
    }

    public function test_stale_store_settings_privileged_fields_and_nonimages_cannot_overwrite_metadata(): void
    {
        $this->signVendor();
        $this->putJson('/user/store-settings', $this->storeFields())->assertOk();
        $this->putJson('/user/store-settings', $this->storeFields(['version' => 0, 'name' => 'قديم']))->assertConflict();
        foreach ([['store_id' => 999], ['mall_id' => 99], ['status' => 'inactive'], ['category' => 'unknown'], ['hero_path' => '../../secret']] as $bad) {
            $this->putJson('/user/store-settings', $this->storeFields($bad))->assertUnprocessable();
        }
        $this->post('/user/store-settings', $this->storeFields(['logo_file' => UploadedFile::fake()->create('bad.jpg', 1, 'image/jpeg')]) + ['_method' => 'PUT'], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertSame('هوية المتجر', $this->store->fresh()->name);
    }

    public function test_store_photo_replacement_and_failed_save_clean_up_only_new_private_files(): void
    {
        $this->signVendor();
        $this->post('/user/store-settings', $this->storeFields(['hero_file' => $this->photo('first.png')]) + ['_method' => 'PUT'], ['Accept' => 'application/json'])->assertOk();
        $first = $this->store->fresh()->preference->hero_path;
        StorePreference::saving(fn () => throw new \RuntimeException('store settings unavailable'));
        try {
            $this->post('/user/store-settings', $this->storeFields(['hero_file' => $this->photo('second.png')]) + ['_method' => 'PUT'], ['Accept' => 'application/json'])->assertStatus(500);
        } finally {
            StorePreference::flushEventListeners();
        }
        $this->assertSame([$first], Storage::disk('local')->allFiles('store-branding'));
        $this->assertSame($first, $this->store->fresh()->preference->hero_path);
    }

    public function test_store_configuration_permission_and_foreign_store_media_scope_are_enforced(): void
    {
        $this->signVendor();
        $this->post('/user/store-settings', $this->storeFields(['logo_file' => $this->photo('logo.png')]) + ['_method' => 'PUT'], ['Accept' => 'application/json'])->assertOk();
        $other = $this->store($this->mall, 'second');
        $otherUser = $this->actor('vendor', $other);
        $this->actingAs($otherUser, 'web')->withSession(['nexora.vendor.version' => 0]);
        $this->get('/user/stores/'.$this->store->id.'/photo/logo')->assertNotFound();
        $this->signVendor();
        Role::where('name', 'vendor')->first()->abilities()->where('ability', 'store.configure')->update(['type' => 'deny']);
        $this->putJson('/user/store-settings', $this->storeFields())->assertForbidden();
    }

    public function test_owner_snapshot_uses_sql_accounts_malls_stores_and_orders_without_browser_profiles_or_private_contacts(): void
    {
        $this->purchase();
        $this->signOwner();
        $response = $this->getJson('/owner/snapshot')->assertOk()->assertJsonCount(1, 'snapshot.customers')->assertJsonCount(1, 'snapshot.orders')->assertJsonCount(1, 'snapshot.stores');
        $response->assertJsonPath('snapshot.customers.0.email', $this->customer->email)->assertJsonPath('snapshot.orders.0.mallId', $this->mall->slug)
            ->assertDontSee('+963 912')->assertDontSee('عنوان التوصيل بالتفصيل')->assertDontSee('two_factor_secret')->assertDontSee('password');
    }

    public function test_owner_can_block_restore_archive_and_unarchive_customer_without_erasing_history_or_two_factor(): void
    {
        $this->purchase();
        app(EnableTwoFactorAuthentication::class)($this->customer);
        $secret = $this->customer->fresh()->getRawOriginal('two_factor_secret');
        $this->signOwner();
        $this->customerState('blocked')->assertOk()->assertJsonPath('customer.state', 'blocked');
        $this->assertSame(1, $this->customer->fresh()->version);
        $this->customerState('active')->assertOk();
        $this->customerState('archived')->assertOk();
        $this->assertTrue($this->customer->fresh()->trashed());
        $this->assertDatabaseCount('orders', 1);
        $version = $this->customer->fresh()->version;
        $this->customerState('active', $version)->assertOk();
        $this->assertFalse($this->customer->fresh()->trashed());
        $this->assertSame($secret, $this->customer->fresh()->getRawOriginal('two_factor_secret'));
    }

    public function test_customer_changes_are_versioned_and_do_not_allow_editing_vendor_or_hybrid_accounts(): void
    {
        $this->signVendor();
        $vendor = $this->vendor;
        $this->signOwner();
        $this->customerState('blocked')->assertOk();
        $this->customerState('active', 0)->assertConflict();
        $this->patchJson('/owner/customers/'.$vendor->id.'/state', ['state' => 'blocked', 'version' => 0])->assertNotFound();
        $this->customer->roles()->attach(Role::where('name', 'vendor')->value('id'));
        $this->customerState('active')->assertNotFound();
        $this->assertSame('active', $vendor->fresh()->status);
    }

    public function test_customer_archive_is_idempotent_and_owner_cannot_inject_credentials_or_roles(): void
    {
        $this->signOwner();
        $this->customerState('archived')->assertOk();
        $version = $this->customer->fresh()->version;
        $this->customerState('archived', 0)->assertOk();
        $this->assertSame($version, $this->customer->fresh()->version);
        $this->patchJson('/owner/customers/'.$this->customer->id.'/state', ['state' => 'active', 'version' => $version, 'password' => 'Changed-password-123'])->assertUnprocessable();
    }

    public function test_reactivated_customer_must_reauthenticate_old_session_and_old_shopping_context_is_not_revealed(): void
    {
        $this->actingAs($this->customer, 'web')->withSession(['nexora.customer.version' => 0]);
        $saved = $this->add();
        $this->signOwner();
        $this->customerState('blocked')->assertOk();
        $this->customerState('active')->assertOk();
        $this->actingAs($this->customer->fresh(), 'web')->withSession(['nexora.customer.version' => 0]);
        $this->getJson('/customer/purchases')->assertUnauthorized();
        $this->actingAs($this->customer->fresh(), 'web')->withSession(['nexora.customer.version' => 0]);
        $state = $this->getJson('/customer/shopping-state')->assertOk()->json('state');
        $this->assertFalse($state['customer']);
        $this->assertNotSame($saved['context'], $state['context']);
        $this->assertSame([], $state['items']);
    }

    public function test_owner_customer_permission_and_report_permission_are_separate(): void
    {
        $this->purchase();
        $this->signOwner();
        $role = Role::where('name', 'owner')->first();
        $role->abilities()->where('ability', 'customer.manage')->update(['type' => 'deny']);
        $this->getJson('/owner/snapshot')->assertOk()->assertJsonCount(0, 'snapshot.customers')->assertJsonCount(1, 'snapshot.orders');
        $this->customerState('blocked')->assertForbidden();
        $role->abilities()->where('ability', 'platform.report')->update(['type' => 'deny']);
        $this->getJson('/owner/snapshot')->assertOk()->assertJsonCount(0, 'snapshot.orders')->assertJsonCount(0, 'snapshot.stores');
    }

    public function test_platform_settings_and_logo_are_real_versioned_and_private(): void
    {
        $this->signOwner();
        $this->post('/owner/platform/settings', $this->platformFields(['logo_file' => $this->photo('platform.png')]) + ['_method' => 'PUT'], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('snapshot.d.settings.name', 'منصة الاختبار');
        $this->get('/owner/platform/logo')->assertOk();
        $this->assertSame(2, PlatformPreference::current()->version);
        $this->putJson('/owner/platform/settings', $this->platformFields(['version' => 1, 'name' => 'قديم']))->assertConflict();
        $this->putJson('/owner/platform/settings', $this->platformFields(['removeLogo' => true]))->assertOk();
        $this->get('/owner/platform/logo')->assertNotFound();
        $this->assertSame([], Storage::disk('local')->allFiles('platform-branding'));
    }

    public function test_platform_settings_validation_permission_and_failed_upload_save_preserve_old_settings(): void
    {
        $this->signOwner();
        $this->putJson('/owner/platform/settings', $this->platformFields(['order' => 'bad']))->assertUnprocessable();
        PlatformPreference::updating(fn () => throw new \RuntimeException('settings unavailable'));
        try {
            $this->post('/owner/platform/settings', $this->platformFields(['logo_file' => $this->photo('platform.png')]) + ['_method' => 'PUT'], ['Accept' => 'application/json'])->assertStatus(500);
        } finally {
            PlatformPreference::flushEventListeners();
        }
        $this->assertSame([], Storage::disk('local')->allFiles('platform-branding'));
        $this->assertDatabaseCount('platform_preferences', 0);
        Role::where('name', 'owner')->first()->abilities()->where('ability', 'platform.configure')->update(['type' => 'deny']);
        $this->putJson('/owner/platform/settings', $this->platformFields())->assertForbidden();
    }

    public function test_manager_operational_products_and_offers_are_real_and_mall_scoped(): void
    {
        $this->offer();
        $this->signManager();
        $this->getJson('/admin/dashboard/operations')->assertOk()->assertJsonCount(1, 'goods')->assertJsonCount(1, 'offers')->assertJsonPath('goods.0.name', $this->product->name);
        $other = Mall::create(['name' => 'آخر', 'slug' => 'other', 'city' => 'حلب', 'status' => 'active']);
        $this->actingAs($this->manager($other), 'admin')->withSession(['nexora.admin.version' => 0]);
        $this->getJson('/admin/dashboard/operations')->assertOk()->assertJsonCount(0, 'goods')->assertJsonCount(0, 'offers');
        $this->get('/admin/dashboard/products/'.$this->product->id.'/image')->assertNotFound();
    }

    public function test_order_notifications_are_persisted_per_actor_and_replaying_the_event_never_duplicates_them(): void
    {
        $this->signVendor();
        $this->signManager();
        $this->actingAs($this->customer, 'web');
        $order = $this->purchase();
        $event = OperationEvent::where('kind', 'order.created')->firstOrFail();
        $this->assertSame(3, PortalNotice::where('operation_event_id', $event->id)->count());
        OperationEvent::record($event->source_key, $event->kind, $event->context);
        $this->assertSame(3, PortalNotice::where('operation_event_id', $event->id)->count());
        $this->getJson('/customer/notices')->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('unread', 1)->assertJsonPath('items.0.message', $order['id']);
        $this->signVendor();
        $response = $this->getJson('/user/notices')->assertOk()->assertJsonCount(1, 'items');
        $this->assertStringEndsWith('-1', $response->json('items.0.message'));
    }

    public function test_notice_read_and_read_all_are_monotonic_actor_scoped_and_support_unchanged_polling(): void
    {
        $this->purchase();
        $feed = $this->getJson('/customer/notices')->assertOk()->json();
        $this->getJson('/customer/notices?version='.$feed['version'])->assertOk()->assertJsonPath('unchanged', true)->assertJsonMissingPath('items');
        $this->postJson('/customer/notices/'.$feed['items'][0]['id'].'/read', [])->assertOk();
        $this->postJson('/customer/notices/'.$feed['items'][0]['id'].'/read', [])->assertOk();
        $this->getJson('/customer/notices')->assertJsonPath('unread', 0);
        $this->postJson('/customer/notices/read-all', ['cursor' => $feed['cursor']])->assertOk();
        $this->postJson('/customer/notices/read-all', ['cursor' => $feed['cursor'], 'user_id' => 999])->assertUnprocessable();
    }

    public function test_another_customer_vendor_or_portal_cannot_read_or_mark_someone_elses_notice(): void
    {
        $this->purchase();
        $feed = $this->getJson('/customer/notices')->assertOk()->json();
        $other = $this->actor('customer');
        $this->actingAs($other, 'web');
        $this->getJson('/customer/notices')->assertOk()->assertJsonCount(0, 'items');
        $this->postJson('/customer/notices/'.$feed['items'][0]['id'].'/read', [])->assertNotFound();
        $this->getJson('/user/notices')->assertForbidden();
    }

    public function test_revoked_ability_hides_old_notices_and_denies_read_mutations(): void
    {
        $this->purchase();
        $feed = $this->getJson('/customer/notices')->assertOk()->json();
        Role::where('name', 'customer')->first()->abilities()->where('ability', 'customer.orders')->update(['type' => 'deny']);
        $this->getJson('/customer/notices')->assertOk()->assertJsonCount(0, 'items')->assertJsonPath('unread', 0);
        $this->postJson('/customer/notices/'.$feed['items'][0]['id'].'/read', [])->assertNotFound();
    }

    public function test_stock_alerts_are_generated_only_on_decrease_at_the_configured_threshold(): void
    {
        $this->signManager();
        $this->mall->preference()->create(['low_stock' => 2, 'show_alerts' => true]);
        $this->product->forceFill(['stock' => 2])->save();
        $this->assertSame(1, OperationEvent::where('kind', 'stock.low')->count());
        $this->getJson('/admin/dashboard/notices')->assertOk()->assertJsonPath('items.0.title', 'مخزون منخفض');
        $this->product->update(['name' => 'اسم آخر']);
        $this->assertSame(1, OperationEvent::where('kind', 'stock.low')->count());
        $this->product->forceFill(['stock' => 8])->save();
        $this->assertSame(1, OperationEvent::where('kind', 'stock.low')->count());
    }

    public function test_guests_and_unverified_enabled_accounts_cannot_read_private_notifications(): void
    {
        Auth::guard('web')->logout();
        $this->getJson('/customer/notices')->assertUnauthorized();
        $this->signVendor();
        app(EnableTwoFactorAuthentication::class)($this->vendor);
        $this->vendor->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($this->vendor->fresh(), 'web')->withSession(['nexora.two_factor.web' => null]);
        $this->getJson('/user/notices')->assertUnauthorized();
    }
}
