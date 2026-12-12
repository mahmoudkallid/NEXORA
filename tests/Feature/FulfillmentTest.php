<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\FulfillmentReceipt;
use App\Models\Mall;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Product;
use App\Models\PortalNotice;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class FulfillmentTest extends TestCase
{
    use RefreshDatabase;

    private Mall $mall;
    private Order $order;
    private Admin $officer;
    private Admin $manager;
    private User $customer;
    private array $vendors = [];
    private array $products = [];
    private array $branches = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->mall = Mall::create(['name' => 'مول الحمرا', 'slug' => 'hamra', 'city' => 'حلب', 'status' => 'active']);
        $this->customer = User::create(['name' => 'زبون الاختبار', 'email' => 'buyer@example.test', 'password' => 'Private-password-123', 'status' => 'active']);
        $this->customer->roles()->sync([Role::where('name', 'customer')->value('id')]);
        $this->order = $this->customer->orders()->create(['reference' => 'NX-'.Str::ulid(), 'checkout_token' => Str::uuid(), 'request_hash' => str_repeat('a', 64),
            'currency' => 'USD', 'method' => 'delivery', 'payment_method' => 'cash_on_delivery', 'customer_name' => 'اسم خاص بالزبون',
            'customer_phone' => '+963912345678', 'customer_city' => 'حلب', 'customer_area' => 'الفرقان', 'customer_address' => 'عنوان خاص بالزبون',
            'items_total' => '178.20', 'delivery_fee' => '1.00', 'total' => '179.20']);
        $this->order->forceFill(['status' => 3])->save();
        for ($i = 0; $i < 2; $i++) {
            $store = $this->mall->stores()->create(['name' => 'المتجر '.$i, 'slug' => 'store-'.$i, 'category' => 'fashion', 'status' => 'active']);
            $vendor = User::create(['name' => 'تاجر '.$i, 'email' => 'vendor-'.$i.'@example.test', 'password' => 'Private-password-123', 'status' => 'active', 'store_id' => $store->id]);
            $vendor->roles()->sync([Role::where('name', 'vendor')->value('id')]);
            $product = $store->products()->create(['name' => 'منتج '.$i, 'category' => 'ملابس', 'price' => '89.10']);
            $product->forceFill(['stock' => 7, 'reserved_stock' => 1])->save();
            $branch = $this->order->subOrders()->create(['reference' => $this->order->reference.'-'.($i + 1), 'mall_id' => $this->mall->id,
                'store_id' => $store->id, 'mall_name' => $this->mall->name, 'store_name' => $store->name, 'items_total' => '89.10']);
            $branch->forceFill(['status' => 3])->save();
            $branch->items()->create(['product_id' => $product->id, 'name' => $product->name, 'category' => $product->category,
                'unit_price' => '89.10', 'quantity' => 1, 'line_total' => '89.10', 'image_category' => 'fashion']);
            $this->vendors[] = $vendor;$this->products[] = $product;$this->branches[] = $branch;
        }
        $this->manager = $this->admin('mall_manager');
        $this->officer = $this->admin('officer');
        app(EnableTwoFactorAuthentication::class)($this->officer);
        $this->officer->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->signOfficer();
    }

    private function admin(string $role, ?Mall $mall = null): Admin
    {
        $actor = Admin::create(['name' => 'موظف الاختبار', 'email' => Str::uuid().'@example.test', 'password' => 'Private-password-123', 'status' => 'active', 'mall_id' => ($mall ?? $this->mall)->id]);
        $actor->roles()->sync([Role::where('name', $role)->value('id')]);
        return $actor;
    }

    private function signOfficer(?Admin $actor = null): void
    {
        $actor ??= $this->officer;
        $this->actingAs($actor, 'admin')->withSession(['nexora.fulfillment.version' => $actor->version, 'nexora.two_factor.admin' => (string) $actor->id]);
    }

    private function code(int $i = 0): string
    {
        $this->actingAs($this->vendors[$i], 'web')->withSession(['nexora.vendor.version' => $this->vendors[$i]->version]);
        $code = $this->postJson('/user/sub-orders/'.$this->branches[$i]->reference.'/collection-code', [])->assertOk()->json('code');
        $this->signOfficer();
        return $code;
    }

    private function scan(string $code, ?int $version = null)
    {
        return $this->postJson('/fulfillment/orders/'.$this->order->reference.'/scan', ['code' => $code, 'version' => $version ?? $this->order->fresh()->version]);
    }

    private function assemble(?int $version = null)
    {
        return $this->postJson('/fulfillment/orders/'.$this->order->reference.'/assemble', ['version' => $version ?? $this->order->fresh()->version]);
    }

    public function test_qr_is_server_authenticated_private_and_only_available_to_the_ready_store(): void
    {
        $code = $this->code();$this->assertStringStartsWith('NXCOL1.', $code);
        $raw = $this->branches[0]->fresh()->getRawOriginal('collection_nonce');
        $proof = json_decode(Crypt::decryptString(substr($code, 7)), true);
        $this->assertNotSame($proof['nonce'], $raw);
        $this->assertArrayNotHasKey('collection_nonce', $this->branches[0]->fresh()->toArray());
        $this->actingAs($this->vendors[1], 'web');
        $this->postJson('/user/sub-orders/'.$this->branches[0]->reference.'/collection-code', [])->assertNotFound();
        $this->branches[1]->forceFill(['status' => 2])->save();
        $this->postJson('/user/sub-orders/'.$this->branches[1]->reference.'/collection-code', [])->assertConflict();
        $this->actingAs($this->customer, 'web');
        $this->postJson('/user/sub-orders/'.$this->branches[0]->reference.'/collection-code', [])->assertForbidden();
    }

    public function test_reissued_qr_keeps_existing_prints_valid_without_exposing_a_nonce_in_snapshots(): void
    {
        $first = $this->code();$second = $this->code();
        $this->scan($first)->assertOk()->assertJsonPath('replayed', false);
        $this->scan($second)->assertOk()->assertJsonPath('replayed', true);
        $this->assertDatabaseCount('fulfillment_receipts', 1);
        $this->assertDatabaseCount('order_events', 1);
        $this->getJson('/fulfillment/orders')->assertOk()->assertDontSee('collection_nonce')->assertDontSee($second);
    }

    private function incomingCode(int $index = 0): string
    {
        return '/fulfillment/orders/'.$this->order->reference.'/branches/'.$this->branches[$index]->reference.'/collection-code';
    }

    public function test_vendor_card_arrives_for_same_mall_without_implicitly_receiving_a_branch(): void
    {
        $this->getJson($this->incomingCode())->assertConflict();
        $this->assertNull($this->branches[0]->fresh()->collection_nonce);
        $original = $this->code();
        $nonce = $this->branches[0]->fresh()->collection_nonce;
        $version = $this->order->fresh()->version;
        $notice = PortalNotice::where('portal', 'fulfillment')->where('title', 'وصلت بطاقة تجميع من المتجر')->firstOrFail();
        $this->assertSame($this->officer->id, $notice->recipient_id);
        $this->assertStringContainsString('#scanner?id='.$this->order->reference, $notice->destination);
        $this->code();
        $this->assertSame(1, PortalNotice::where('portal', 'fulfillment')->where('title', 'وصلت بطاقة تجميع من المتجر')->count());
        $this->getJson('/fulfillment/orders')->assertOk()->assertJsonPath('orders.0.subOrders.0.collectionCodeReady', true)
            ->assertDontSee($original)->assertDontSee($nonce);
        $response = $this->getJson($this->incomingCode())->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $code = $response->json('code');
        $this->assertSame(json_decode(Crypt::decryptString(substr($original, 7)), true), json_decode(Crypt::decryptString(substr($code, 7)), true));
        $this->assertSame($nonce, $this->branches[0]->fresh()->collection_nonce);
        $this->assertSame($version, $this->order->fresh()->version);
        $this->assertDatabaseCount('fulfillment_receipts', 0);
        $this->scan($code)->assertOk()->assertJsonPath('orders.0.subOrders.0.collectionCodeReady', false);
        $this->getJson($this->incomingCode())->assertConflict();
    }

    public function test_incoming_collection_card_is_private_scoped_and_unavailable_after_cancellation(): void
    {
        $this->code();
        Auth::guard('admin')->logout();
        $this->getJson($this->incomingCode())->assertUnauthorized();
        $this->actingAs($this->customer, 'web');
        $this->getJson($this->incomingCode())->assertUnauthorized();
        $otherMall = Mall::create(['name' => 'Other mall', 'slug' => 'incoming-other', 'city' => 'Test city', 'status' => 'active']);
        $other = $this->admin('officer', $otherMall);
        $this->signOfficer($other);
        $this->getJson($this->incomingCode())->assertNotFound();
        $this->signOfficer();
        $this->getJson(str_replace($this->branches[0]->reference, 'missing-branch', $this->incomingCode()))->assertNotFound();
        $this->order->forceFill(['status' => 7, 'cancelled_at' => now()])->save();
        $this->getJson($this->incomingCode())->assertConflict();
        $this->assertDatabaseCount('fulfillment_receipts', 0);
    }

    public function test_incoming_card_requires_scan_permission_and_verified_enabled_two_factor(): void
    {
        $this->code();
        $this->withSession(['nexora.two_factor.admin' => null]);
        $this->getJson($this->incomingCode())->assertUnauthorized();
        $this->signOfficer();
        Role::where('name', 'officer')->first()->abilities()->where('ability', 'suborder.scan')->update(['type' => 'deny']);
        $this->getJson($this->incomingCode())->assertForbidden();
        $this->assertDatabaseCount('fulfillment_receipts', 0);
    }

    public function test_failed_incoming_notice_rolls_back_first_merchant_card_issuance(): void
    {
        $this->actingAs($this->vendors[0], 'web')->withSession(['nexora.vendor.version' => $this->vendors[0]->version]);
        PortalNotice::creating(fn () => throw new \RuntimeException('Notice unavailable'));
        try {
            $this->postJson('/user/sub-orders/'.$this->branches[0]->reference.'/collection-code', [])->assertStatus(500);
        } finally {
            PortalNotice::flushEventListeners();
        }
        $this->assertNull($this->branches[0]->fresh()->collection_nonce);
        $this->assertDatabaseMissing('operation_events', ['source_key' => 'collection-code:'.$this->branches[0]->id]);
        $this->assertDatabaseCount('fulfillment_receipts', 0);
    }

    public function test_only_verified_qr_is_accepted_including_manual_paste(): void
    {
        foreach ([$this->branches[0]->reference, 'bad', json_encode(['version' => 1, 'parentId' => $this->order->reference,
            'subOrderId' => $this->branches[0]->reference, 'storeId' => (string) $this->branches[0]->store_id])] as $raw) {
            $this->scan($raw)->assertUnprocessable();
        }
        $code = $this->code();
        $this->scan(substr($code, 0, -5).'wrong')->assertUnprocessable();
        $this->assertDatabaseCount('fulfillment_receipts', 0);
    }

    public function test_receipt_is_idempotent_and_stale_second_device_cannot_overwrite_new_state(): void
    {
        $one = $this->code();$two = $this->code(1);$version = $this->order->version;
        $this->scan($one, $version)->assertOk()->assertJsonPath('replayed', false);
        $this->scan($one, $version)->assertOk()->assertJsonPath('replayed', true);
        $this->scan($two, $version)->assertConflict();
        $this->assertDatabaseCount('fulfillment_receipts', 1);
        $this->scan($two)->assertOk();$this->assertDatabaseCount('fulfillment_receipts', 2);
        $this->assertSame(3, $this->order->fresh()->status);
    }

    public function test_all_branches_must_be_received_before_atomic_idempotent_assembly(): void
    {
        $one = $this->code();$two = $this->code(1);
        $this->assemble()->assertConflict();$this->scan($one)->assertOk();$this->assemble()->assertConflict();$this->scan($two)->assertOk();
        $version = $this->order->fresh()->version;
        $this->assemble($version - 1)->assertConflict();
        $this->assemble($version)->assertOk()->assertJsonPath('replayed', false)->assertJsonPath('orders.0.status', 4);
        $this->assemble($version)->assertOk()->assertJsonPath('replayed', true);
        $this->scan($one, 1)->assertOk()->assertJsonPath('replayed', true);
        $this->assertSame([4, 4], $this->order->subOrders()->pluck('status')->all());
        $this->assertNotNull($this->order->fresh()->assembled_at);
        $this->assertSame('unpaid', $this->order->fresh()->payment_status);
        foreach ($this->products as $product) {$this->assertSame(7, $product->fresh()->stock);$this->assertSame(1, $product->fresh()->reserved_stock);}
        $this->assertDatabaseCount('order_events', 3);
    }

    public function test_an_unready_branch_or_changed_nonce_cannot_be_received(): void
    {
        $code = $this->code();$this->branches[0]->forceFill(['status' => 2])->save();
        $this->scan($code)->assertConflict();
        $this->branches[0]->forceFill(['status' => 3, 'collection_nonce' => Str::random(64)])->save();
        $this->scan($code)->assertUnprocessable();$this->assertDatabaseCount('fulfillment_receipts', 0);
    }

    public function test_wrong_order_and_other_mall_are_rejected_without_receipt_or_contact_leaks(): void
    {
        $code = $this->code();$mall = Mall::create(['name' => 'مول آخر', 'slug' => 'other', 'city' => 'حلب', 'status' => 'active']);
        $other = $this->admin('officer', $mall);app(EnableTwoFactorAuthentication::class)($other);$other->forceFill(['two_factor_confirmed_at' => now()])->save();$this->signOfficer($other);
        $this->getJson('/fulfillment/orders')->assertOk()->assertJsonCount(0, 'orders');
        $this->scan($code)->assertNotFound();$this->assemble()->assertNotFound();
        $this->signOfficer();
        $this->getJson('/fulfillment/orders')->assertOk()->assertJsonCount(1, 'orders')
            ->assertDontSee('عنوان خاص بالزبون')->assertDontSee('+963912345678')->assertDontSee('buyer@example.test')->assertDontSee('customer');
        $proof = json_decode(Crypt::decryptString(substr($code, 7)), true);$proof['order']++;
        $this->scan('NXCOL1.'.Crypt::encryptString(json_encode($proof)))->assertUnprocessable();
    }

    public function test_scan_and_assembly_have_distinct_gates_and_ignore_no_forged_actor_fields(): void
    {
        $code = $this->code();$url = '/fulfillment/orders/'.$this->order->reference;
        $this->postJson($url.'/scan', ['code' => $code, 'version' => 1, 'admin_id' => 999])->assertUnprocessable();
        $this->postJson($url.'/assemble', ['version' => 1, 'payment_status' => 'paid'])->assertUnprocessable();
        Role::where('name', 'officer')->first()->abilities()->where('ability', 'suborder.scan')->update(['type' => 'deny']);
        $this->scan($code)->assertForbidden();$this->getJson('/fulfillment/orders')->assertOk();
        Role::where('name', 'officer')->first()->abilities()->where('ability', 'order.assemble')->update(['type' => 'deny']);
        $this->assemble()->assertForbidden();
        $this->postJson($url.'/deliver', ['version' => 1])->assertUnprocessable();
    }

    public function test_receipt_and_assembly_roll_back_when_audit_record_fails(): void
    {
        $code = $this->code();OrderEvent::creating(fn () => throw new \RuntimeException('Audit unavailable'));
        try {$this->scan($code)->assertStatus(500);} finally {OrderEvent::flushEventListeners();}
        $this->assertDatabaseCount('fulfillment_receipts', 0);$this->assertSame(1, $this->order->fresh()->version);
        $this->scan($code)->assertOk();$this->scan($this->code(1))->assertOk();
        OrderEvent::creating(fn () => throw new \RuntimeException('Audit unavailable'));
        try {$this->assemble()->assertStatus(500);} finally {OrderEvent::flushEventListeners();}
        $this->assertSame(3, $this->order->fresh()->status);$this->assertNull($this->order->fresh()->assembled_at);
        $this->assertSame([3, 3], $this->order->subOrders()->pluck('status')->all());
    }

    public function test_guests_and_unverified_enrolled_officers_cannot_read_or_operate(): void
    {
        Auth::guard('admin')->logout();$this->get('/fulfillment/dashboard')->assertRedirect('/fulfillment/index.html');
        $this->getJson('/fulfillment/orders')->assertUnauthorized();
        $this->signOfficer();$this->session(['nexora.two_factor.admin' => null]);
        $this->getJson('/fulfillment/orders')->assertUnauthorized();
        $this->signOfficer();$this->deleteJson('/auth/fulfillment/two-factor', ['password' => 'wrong-password'])->assertUnprocessable();
        $this->assertTrue($this->officer->fresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_login_enrollment_challenge_and_recovery_are_bound_to_the_officer_portal(): void
    {
        Auth::guard('admin')->logout();$fresh = $this->admin('officer');
        $this->postJson('/auth/fulfillment/login', ['email' => $fresh->email, 'password' => 'Private-password-123'])
            ->assertOk()->assertJsonPath('redirect_url', '/fulfillment/dashboard')->assertJsonPath('two_factor_setup_required', false);
        $this->get('/fulfillment/dashboard')->assertOk();
        $this->get('/fulfillment/index.html')->assertRedirect('/fulfillment/dashboard');
        $this->get('/fulfillment/security.html')->assertOk()->assertSee('التحقق بخطوتين اختياري');
        $this->getJson('/fulfillment/orders')->assertOk();
        $this->postJson('/auth/logout', [])->assertOk();
        $this->postJson('/auth/fulfillment/login', ['email' => $this->officer->email, 'password' => 'Private-password-123'])->assertOk()->assertJsonPath('two_factor_required', true);
        $recovery = $this->officer->recoveryCodes()[0];
        $this->postJson('/auth/admin/two-factor-challenge', ['recovery_code' => $recovery])->assertUnprocessable();
        $this->postJson('/auth/fulfillment/two-factor-challenge', ['recovery_code' => $recovery])->assertOk()->assertJsonPath('redirect_url', '/fulfillment/dashboard');
        $this->get('/fulfillment/dashboard')->assertOk();
        $this->assertNotContains($recovery, $this->officer->fresh()->recoveryCodes());
    }

    public function test_officer_can_opt_in_after_entering_dashboard_and_disable_with_verified_session_and_password(): void
    {
        $this->postJson('/auth/logout', [])->assertOk();
        $officer = $this->admin('officer');
        $credentials = ['email' => $officer->email, 'password' => 'Private-password-123'];
        $this->postJson('/auth/fulfillment/login', $credentials)->assertOk()
            ->assertJsonPath('two_factor_setup_required', false)->assertJsonPath('redirect_url', '/fulfillment/dashboard');
        $this->get('/fulfillment/dashboard')->assertOk();
        $this->get('/fulfillment/security.html')->assertOk()->assertSee('التحقق بخطوتين اختياري');
        $this->postJson('/auth/fulfillment/two-factor', ['password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/auth/fulfillment/two-factor', ['password' => $credentials['password']])->assertOk()->assertJsonStructure(['qr_code']);
        // An unfinished setup never becomes a mandatory gate.
        $this->get('/fulfillment/dashboard')->assertOk();
        $this->getJson('/fulfillment/orders')->assertOk();
        $code = app(Google2FA::class)->getCurrentOtp(Crypt::decrypt($officer->fresh()->two_factor_secret));
        $this->postJson('/auth/fulfillment/two-factor/confirm', ['code' => $code])->assertOk()->assertJsonCount(8, 'recovery_codes');
        $this->postJson('/auth/logout', [])->assertOk();
        $this->postJson('/auth/fulfillment/login', $credentials)->assertOk()->assertJsonPath('two_factor_required', true);
        $this->getJson('/fulfillment/orders')->assertUnauthorized();
        $this->postJson('/auth/fulfillment/two-factor-challenge', ['recovery_code' => $officer->fresh()->recoveryCodes()[0]])
            ->assertOk()->assertJsonPath('redirect_url', '/fulfillment/dashboard');
        $this->get('/fulfillment/security.html')->assertOk()->assertSee('id="adminDisable"', false);
        $this->deleteJson('/auth/fulfillment/two-factor', ['password' => 'wrong'])->assertUnprocessable();
        $this->assertTrue($officer->fresh()->hasEnabledTwoFactorAuthentication());
        $this->deleteJson('/auth/fulfillment/two-factor', ['password' => $credentials['password']])->assertOk();
        $this->assertFalse($officer->fresh()->hasEnabledTwoFactorAuthentication());
        $this->get('/fulfillment/dashboard')->assertOk();
        $this->postJson('/auth/logout', [])->assertOk();
        $this->postJson('/auth/fulfillment/login', $credentials)->assertOk()
            ->assertJsonPath('two_factor_enabled', false)->assertJsonPath('redirect_url', '/fulfillment/dashboard');
    }

    public function test_manager_creates_only_a_dedicated_officer_in_own_mall(): void
    {
        $this->actingAs($this->manager, 'admin');
        $fields = ['name' => 'موظف جديد', 'email' => 'NEW@example.test', 'status' => 'active', 'password' => 'Private-password-123', 'password_confirmation' => 'Private-password-123'];
        $response = $this->postJson('/admin/dashboard/officers', $fields)->assertCreated()->assertJsonPath('account.role', 'officer')->assertJsonPath('account.version', 1);
        $actor = Admin::findOrFail($response->json('account.recordId'));
        $this->assertSame($this->mall->id, $actor->mall_id);$this->assertSame(['officer'], $actor->roles->pluck('name')->all());
        $this->assertTrue(Hash::check($fields['password'], $actor->password));$this->assertFalse($actor->requiresTwoFactor());$this->assertFalse($actor->super_admin);
        foreach (['super_admin' => true, 'role' => 'owner', 'mall_id' => 999] as $key => $value) {
            $this->postJson('/admin/dashboard/officers', array_replace($fields, ['email' => Str::uuid().'@example.test', $key => $value]))->assertUnprocessable();
        }
        $this->get('/admin/dashboard')->assertOk()->assertViewHas('adminData', fn ($data) => collect($data['d']['accounts'])->contains('id', 'officer:'.$actor->id));
    }

    public function test_officer_edit_preserves_password_2fa_and_revokes_old_sessions_and_pending_challenges(): void
    {
        $secret = $this->officer->two_factor_secret;$password = $this->officer->password;
        $this->actingAs($this->manager, 'admin');$fields = ['name' => 'اسم معدل', 'email' => $this->officer->email, 'status' => 'active', 'version' => 0];
        $this->putJson('/admin/dashboard/officers/'.$this->officer->id, $fields)->assertOk()->assertJsonPath('account.version', 1);
        $this->putJson('/admin/dashboard/officers/'.$this->officer->id, $fields)->assertConflict();
        $this->assertSame($secret, $this->officer->fresh()->two_factor_secret);$this->assertSame($password, $this->officer->fresh()->password);
        $this->actingAs($this->officer->fresh(), 'admin')->withSession(['nexora.fulfillment.version' => 0]);
        $this->getJson('/fulfillment/orders')->assertUnauthorized();
        $this->withSession(['nexora.login' => ['id' => $this->officer->id, 'portal' => 'fulfillment', 'guard' => 'admin', 'expires_at' => now()->addMinutes(5)->timestamp, 'account_version' => 0, 'remember' => false]]);
        $this->postJson('/auth/fulfillment/two-factor-challenge', ['recovery_code' => $this->officer->recoveryCodes()[0]])->assertUnprocessable();
    }

    public function test_other_mall_manager_and_non_officer_accounts_cannot_be_edited_or_converted(): void
    {
        $mall = Mall::create(['name' => 'مول آخر', 'slug' => 'other', 'city' => 'حلب', 'status' => 'active']);
        $other = $this->admin('mall_manager', $mall);$this->actingAs($other, 'admin');
        $data = ['name' => 'خطأ', 'email' => 'other@example.test', 'status' => 'active', 'version' => 0];
        $this->putJson('/admin/dashboard/officers/'.$this->officer->id, $data)->assertNotFound();
        $this->actingAs($this->manager, 'admin');$this->putJson('/admin/dashboard/officers/'.$this->manager->id, $data)->assertNotFound();
        $this->officer->roles()->attach(Role::where('name', 'mall_manager')->value('id'));
        $this->putJson('/admin/dashboard/officers/'.$this->officer->id, $data)->assertNotFound();
    }

    public function test_paused_mall_or_officer_blocks_reads_and_collection(): void
    {
        $code = $this->code();$this->mall->update(['status' => 'inactive']);$this->scan($code)->assertForbidden();
        $this->mall->update(['status' => 'active']);$this->officer->update(['status' => 'inactive']);$this->signOfficer($this->officer->fresh());
        $this->getJson('/fulfillment/orders')->assertForbidden();$this->scan($code)->assertForbidden();
    }
}
