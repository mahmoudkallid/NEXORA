<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ContentTranslation;
use App\Models\Mall;
use App\Models\Offer;
use App\Models\PlatformPreference;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;
use Tests\TestCase;

class TranslationTest extends TestCase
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

    private function translationFields(array $override = []): array
    {
        return array_replace(['locale' => 'en', 'version' => (int) $this->product->fresh()->translation_version, 'source_hash' => $this->product->fresh()->sourceHash(),
            'translations' => ['name' => 'Cotton shirt', 'category' => 'Clothing', 'description' => 'Comfortable everyday cotton.']], $override);
    }

    private function translationUrl(): string
    {
        return '/user/translations/products/'.$this->product->id;
    }

    public function test_arabic_is_default_and_the_language_preference_is_validated_and_persists_in_the_session(): void
    {
        $this->get('/')->assertSee('lang="ar"', false)->assertSee('dir="rtl"', false);
        $this->postJson('/language', ['locale' => 'en'])->assertOk()->assertSessionHas('locale', 'en')->assertCookie('locale');
        $this->get('/')->assertSee('lang="en"', false)->assertSee('dir="ltr"', false)->assertSee('localization.js');
        $this->postJson('/language', ['locale' => '../../private'])->assertUnprocessable();
        $this->postJson('/language', ['locale' => 'ar'])->assertOk();
        $this->get('/')->assertSee('dir="rtl"', false);
    }

    public function test_saved_translations_change_only_catalog_language_not_the_source_price_inventory_or_record_version(): void
    {
        $original = $this->product->getAttributes();
        $this->signVendor();
        $this->putJson($this->translationUrl(), $this->translationFields())->assertOk();
        $fresh = $this->product->fresh();
        foreach (['name', 'price', 'stock', 'version', 'updated_at'] as $field) {
            $this->assertEquals($original[$field] ?? null, $fresh->getAttributes()[$field] ?? null);
        }
        $this->assertSame(1, (int) $fresh->translation_version);
        $this->assertSame('Cotton shirt', $fresh->getTranslation('name', 'en'));
        $this->assertSame($original['name'], $fresh->getTranslation('name', 'ar'));
        $this->postJson('/language', ['locale' => 'en']);
        $this->get('/mall/product.html?id='.$fresh->id)->assertSee('Cotton shirt');
    }

    public function test_identical_source_text_is_isolated_by_record_field_and_tenant(): void
    {
        $this->signVendor();
        $this->putJson($this->translationUrl(), $this->translationFields())->assertOk();
        $otherStore = $this->store($this->mall, 'another');
        $otherProduct = $this->product($otherStore);
        $this->assertSame($otherProduct->name, $otherProduct->getTranslation('name', 'en'));
        $this->product->delete();
        $this->assertSame($otherProduct->name, $otherProduct->fresh()->getTranslation('name', 'en'));
    }

    public function test_source_edits_invalidate_only_stale_fields_and_old_source_hashes_cannot_overwrite_a_translation(): void
    {
        $this->signVendor();
        $fields = $this->translationFields();
        $this->putJson($this->translationUrl(), $fields)->assertOk();
        $this->product->update(['name' => 'منتج باسم أحدث']);
        $fresh = $this->product->fresh();
        $this->assertSame('منتج باسم أحدث', $fresh->getTranslation('name', 'en'));
        $this->assertSame('Clothing', $fresh->getTranslation('category', 'en'));
        $this->putJson($this->translationUrl(), $fields)->assertConflict();
        $this->postJson($this->translationUrl().'/suggest', ['locale' => 'en', 'source_hash' => $fields['source_hash']])->assertConflict();
    }

    public function test_concurrent_translation_edit_is_rejected_and_empty_fields_clear_only_their_own_translation(): void
    {
        $this->signVendor();
        $fields = $this->translationFields();
        $this->putJson($this->translationUrl(), $fields)->assertOk();
        $this->putJson($this->translationUrl(), $fields)->assertConflict();
        $this->putJson($this->translationUrl(), $this->translationFields(['translations' => ['name' => '', 'category' => 'Clothing', 'description' => '']]))->assertOk();
        $this->assertFalse($this->product->fresh()->hasTranslationFor('name', 'en'));
        $this->assertTrue($this->product->fresh()->hasTranslationFor('category', 'en'));
    }

    public function test_other_vendor_and_manager_cannot_read_or_translate_the_vendor_product(): void
    {
        $this->signVendor();
        $other = $this->actor('vendor', $this->store($this->mall, 'other'));
        $this->actingAs($other, 'web')->withSession(['nexora.vendor.version' => 0]);
        $this->get($this->translationUrl())->assertNotFound();
        $this->putJson($this->translationUrl(), $this->translationFields())->assertNotFound();
        $this->signManager();
        $this->get('/admin/dashboard/translations/products/'.$this->product->id)->assertNotFound();
    }

    public function test_permission_removal_prevents_ai_execution_and_generic_multira_writes_remain_closed(): void
    {
        Process::fake();
        $this->signVendor();
        Role::where('name', 'vendor')->first()->abilities()->where('ability', 'product.update')->update(['type' => 'deny']);
        $this->postJson($this->translationUrl().'/suggest', ['locale' => 'en', 'source_hash' => $this->product->sourceHash()])->assertForbidden();
        Process::assertNothingRan();
        $this->postJson('/multira/translations/products/name', ['locale' => 'en'])->assertNotFound();
    }

    public function test_ai_suggestion_is_not_published_until_the_authorized_user_reviews_and_saves(): void
    {
        $this->signVendor();
        Process::fake(['*' => Process::result(output: json_encode(['translations' => ['AI shirt', 'Clothing', 'AI description']]))]);
        $this->postJson($this->translationUrl().'/suggest', ['locale' => 'en', 'source_hash' => $this->product->sourceHash()])->assertOk()->assertJsonPath('translations.name', 'AI shirt');
        $this->assertDatabaseCount('content_translations', 0);
    }

    public function test_ai_failure_or_invalid_result_preserves_the_saved_translation_and_does_not_leak_runtime_output(): void
    {
        $this->signVendor();
        $this->putJson($this->translationUrl(), $this->translationFields())->assertOk();
        foreach ([Process::result(errorOutput: 'sensitive runtime failure', exitCode: 1), Process::result(output: 'not json'), Process::result(output: json_encode(['translations' => ['<script>bad()</script>', 'x', 'x']]))] as $result) {
            Process::fake(['*' => $result]);
            $this->postJson($this->translationUrl().'/suggest', ['locale' => 'en', 'source_hash' => $this->product->sourceHash()])->assertUnprocessable()->assertDontSee('sensitive runtime failure');
        }
        $this->assertSame('Cotton shirt', $this->product->fresh()->getTranslation('name', 'en'));
    }

    public function test_source_change_during_ai_inference_discards_the_outdated_suggestion(): void
    {
        $this->signVendor();
        Process::fake(function () {
            $this->product->update(['name' => 'مصدر جديد']);

            return Process::result(output: json_encode(['translations' => ['Old name', 'Old category', 'Old description']]));
        });
        $hash = $this->product->sourceHash();
        $this->postJson($this->translationUrl().'/suggest', ['locale' => 'en', 'source_hash' => $hash])->assertConflict();
        $this->assertDatabaseCount('content_translations', 0);
    }

    public function test_cpu_lock_prevents_parallel_model_runs_without_creating_any_translation(): void
    {
        $this->signVendor();
        Process::fake();
        $lock = Cache::lock('nexora.local-translation.cpu', 105);
        $lock->get();
        try {
            $this->postJson($this->translationUrl().'/suggest', ['locale' => 'en', 'source_hash' => $this->product->sourceHash()])->assertUnprocessable();
        } finally {
            $lock->release();
        }
        Process::assertNothingRan();
    }

    public function test_unknown_locales_fields_source_assignments_and_markup_are_rejected(): void
    {
        $this->signVendor();
        foreach (['locale' => 'fr', 'source' => ['name' => 'Changed'], 'store_id' => 999, 'translations' => ['name' => '<img src=x>', 'description' => '', 'category' => 'Clothing']] as $key => $value) {
            $this->putJson($this->translationUrl(), $this->translationFields([$key => $value]))->assertUnprocessable();
        }
        $this->putJson($this->translationUrl(), $this->translationFields(['translations' => ['name' => 'Shirt', 'category' => 'Clothing', 'description' => 'Description', 'price' => '0.01']]))->assertUnprocessable();
    }

    public function test_failed_translation_write_rolls_back_all_fields_and_translation_version(): void
    {
        $this->signVendor();
        ContentTranslation::creating(function ($row) {
            if ($row->field === 'description') {
                throw new \RuntimeException('Failed write');
            }
        });
        try {
            $this->putJson($this->translationUrl(), $this->translationFields())->assertStatus(500);
        } finally {
            ContentTranslation::flushEventListeners();
        }
        $this->assertDatabaseCount('content_translations', 0);
        $this->assertSame(0, (int) $this->product->fresh()->translation_version);
    }

    public function test_guests_and_unverified_two_factor_sessions_cannot_open_translation_editor(): void
    {
        Auth::guard('web')->logout();
        $this->getJson($this->translationUrl())->assertUnauthorized();
        $this->signVendor();
        app(EnableTwoFactorAuthentication::class)($this->vendor);
        $this->vendor->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($this->vendor->fresh(), 'web')->withSession(['nexora.two_factor.web' => null]);
        $this->getJson($this->translationUrl())->assertUnauthorized();
    }

    public function test_store_and_owner_translation_editors_have_separate_scopes_and_preserve_arabic_input_values(): void
    {
        $this->signVendor();
        $this->get('/user/translations/stores/'.$this->store->id)->assertOk()->assertSee($this->store->name);
        $this->get('/user/translations/malls/'.$this->mall->id)->assertNotFound();
        $this->signOwner();
        $this->get('/owner/translations/malls/'.$this->mall->id)->assertOk()->assertSee('source_hash')->assertSee($this->mall->name);
    }

    public function test_english_cart_and_checkout_capture_reviewed_names_without_changing_financial_values(): void
    {
        $this->signVendor();
        $this->putJson($this->translationUrl(), $this->translationFields())->assertOk();
        $this->actingAs($this->customer->fresh(), 'web')->withSession(['nexora.customer.version' => 0, 'locale' => 'en']);
        $state = $this->add();
        $this->assertSame('Cotton shirt', $state['products'][0]['name']);
        $order = $this->postJson('/customer/purchases', $this->fields($this->quote()))->assertCreated()->json('order');
        $this->assertSame('89.10', $order['total']);
        $this->assertSame('Cotton shirt', $order['subOrders'][0]['items'][0]['name']);
    }

    public function test_changed_english_content_after_a_quote_requires_a_fresh_review(): void
    {
        $this->signVendor();
        $this->putJson($this->translationUrl(), $this->translationFields())->assertOk();
        $this->actingAs($this->customer->fresh(), 'web')->withSession(['nexora.customer.version' => 0, 'locale' => 'en']);
        $this->add();
        $quote = $this->quote();
        $this->signVendor();
        $fields = $this->translationFields();
        $fields['translations']['name'] = 'Updated reviewed shirt';
        $this->putJson($this->translationUrl(), $fields)->assertOk();
        $this->actingAs($this->customer->fresh(), 'web')->withSession(['nexora.customer.version' => 0, 'locale' => 'en']);
        $this->postJson('/customer/purchases',$this->fields($quote))->assertConflict();
        $this->assertDatabaseCount('orders',0);
    }
}
