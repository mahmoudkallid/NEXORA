<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Mall;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class VendorAccountsTest extends TestCase
{
    use RefreshDatabase;

    private Mall $mall;

    private Store $store;

    private Admin $manager;

    private string $password = 'Private-vendor-password-123';

    private string $base = '/admin/dashboard/vendors';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->mall = Mall::create(['name' => 'مول حلب', 'slug' => 'test', 'city' => 'حلب', 'status' => 'active']);
        $this->store = $this->mall->stores()->create(['name' => 'My SQL store', 'slug' => 'own-store', 'status' => 'active', 'category' => 'fashion']);
        $this->manager = Admin::create(['mall_id' => $this->mall->id, 'name' => 'مدير', 'email' => 'manager@example.test', 'password' => $this->password, 'status' => 'active']);
        $this->manager->roles()->sync([Role::where('name', 'mall_manager')->value('id')]);
        $this->actingAs($this->manager, 'admin');
    }

    private function fields(array $changes = []): array
    {
        return array_replace(['name' => 'SQL Vendor', 'email' => 'vendor@example.test', 'store' => $this->store->id, 'status' => 'active', 'password' => $this->password, 'password_confirmation' => $this->password], $changes);
    }

    private function vendor(bool $enabled = false): User
    {
        $vendor = User::create(['name' => 'SQL Vendor', 'email' => 'vendor@example.test', 'store_id' => $this->store->id, 'password' => $this->password, 'status' => 'active']);
        $vendor->forceFill(['version' => 1])->save();
        $vendor->roles()->sync([Role::where('name', 'vendor')->value('id')]);
        if ($enabled) {
            app(EnableTwoFactorAuthentication::class)($vendor);
            $vendor->forceFill(['two_factor_confirmed_at' => now()])->save();
        }

        return $vendor;
    }

    private function login(User $vendor)
    {
        Auth::guard('web')->logout();

        return $this->postJson('/auth/vendor/login', ['email' => $vendor->email, 'password' => $this->password]);
    }

    private function signedVendor(User $vendor, bool $verified = true): void
    {
        $this->actingAs($vendor, 'web')->withSession([
            'nexora.vendor.version' => $vendor->version,
            'nexora.two_factor.web' => $verified ? (string) $vendor->id : '',
        ]);
    }

    public function test_manager_creates_only_a_vendor_in_their_store_with_private_hashed_password(): void
    {
        $id = $this->postJson($this->base, $this->fields(['email' => 'VENDOR@EXAMPLE.TEST']))->assertCreated()
            ->assertJsonPath('account.email', 'vendor@example.test')->assertJsonPath('account.version', 1)
            ->assertJsonPath('account.store', (string) $this->store->id)->assertJsonPath('account.twoFactorEnabled', false)
            ->assertDontSee($this->password)->json('account.id');
        $vendor = User::findOrFail($id);
        $this->assertTrue(Hash::check($this->password, $vendor->password));
        $this->assertSame(['vendor'], $vendor->roles()->pluck('name')->all());
        $this->assertFalse($vendor->requiresTwoFactor());
        $this->assertFalse($vendor->hasAbility('mall.dashboard'));
        $this->getJson($this->base)->assertOk()->assertJsonCount(1, 'accounts')->assertDontSee('two_factor_secret')->assertDontSee($vendor->password);
    }

    public function test_account_edit_is_versioned_and_does_not_change_password_store_roles_or_two_factor(): void
    {
        $vendor = $this->vendor(true);
        $before = $vendor->getAttributes();
        $this->putJson($this->base.'/'.$vendor->id, ['name' => 'Updated Vendor', 'email' => 'updated@example.test', 'status' => 'inactive', 'version' => 1])
            ->assertOk()->assertJsonPath('account.version', 2)->assertJsonPath('account.twoFactorEnabled', true);
        $vendor->refresh();
        foreach (['password', 'store_id', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'] as $key) {
            $this->assertSame($before[$key], $vendor->getAttributes()[$key]);
        }
        $this->putJson($this->base.'/'.$vendor->id, ['name' => 'Stale', 'email' => 'stale@example.test', 'status' => 'active', 'version' => 1])->assertConflict();
        $this->assertSame('Updated Vendor', $vendor->fresh()->name);
    }

    public function test_foreign_mall_accounts_and_store_assignments_are_rejected(): void
    {
        $otherMall = Mall::create(['name' => 'Other mall', 'slug' => 'other', 'city' => 'إدلب', 'status' => 'active']);
        $otherStore = $otherMall->stores()->create(['name' => 'Secret Store', 'slug' => 'other', 'status' => 'active']);
        $vendor = $this->vendor();
        $vendor->store()->associate($otherStore)->save();
        $this->getJson($this->base)->assertOk()->assertJsonCount(0, 'accounts')->assertDontSee('vendor@example.test');
        $this->postJson($this->base, $this->fields(['email' => 'another@example.test', 'store' => $otherStore->id]))->assertUnprocessable()->assertJsonValidationErrors('store');
        $this->putJson($this->base.'/'.$vendor->id, ['name' => 'Forbidden', 'email' => $vendor->email, 'status' => 'inactive', 'version' => 1])->assertNotFound();
        $this->assertSame('active', $vendor->fresh()->status);
    }

    public function test_customer_email_is_not_promoted_to_a_vendor_and_hybrid_accounts_are_not_editable(): void
    {
        $customer = User::create(['name' => 'Customer', 'email' => 'customer@example.test', 'password' => $this->password, 'status' => 'active', 'store_id' => $this->store->id]);
        $customer->roles()->sync([Role::where('name', 'customer')->value('id')]);
        $this->postJson($this->base, $this->fields(['email' => $customer->email]))->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->putJson($this->base.'/'.$customer->id, ['name' => 'No', 'email' => $customer->email, 'status' => 'inactive', 'version' => 0])->assertNotFound();
        $customer->roles()->attach(Role::where('name', 'vendor')->value('id'));
        $this->putJson($this->base.'/'.$customer->id, ['name' => 'No', 'email' => $customer->email, 'status' => 'inactive', 'version' => 0])->assertNotFound();
        $this->assertSame('Customer', $customer->fresh()->name);
    }

    public function test_privileged_fields_and_weak_passwords_are_rejected_on_creation_and_edit(): void
    {
        foreach (['role' => 'owner', 'roles' => [1], 'super_admin' => true, 'mall_id' => $this->mall->id, 'store_id' => $this->store->id, 'version' => 99, 'id' => 99] as $key => $value) {
            $this->postJson($this->base, $this->fields([$key => $value]))->assertUnprocessable()->assertJsonValidationErrors($key);
        }
        $this->postJson($this->base, $this->fields(['password' => 'short', 'password_confirmation' => 'short']))->assertUnprocessable();
        $this->postJson($this->base, $this->fields(['password_confirmation' => 'different']))->assertUnprocessable();
        $vendor = $this->vendor();
        $this->putJson($this->base.'/'.$vendor->id, ['name' => 'No', 'email' => $vendor->email, 'status' => 'active', 'version' => 1, 'password' => 'replacement-password-123'])->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->putJson($this->base.'/'.$vendor->id, ['name' => 'No', 'email' => $vendor->email, 'status' => 'active', 'version' => 1, 'store' => $this->store->id])->assertUnprocessable()->assertJsonValidationErrors('store');
        $this->assertTrue(Hash::check($this->password, $vendor->fresh()->password));
    }

    public function test_staff_manage_permission_is_required_including_when_the_store_is_readable(): void
    {
        $role = Role::where('name', 'mall_manager')->firstOrFail();
        $role->updateWithAbilities(['name' => 'mall_manager', 'abilities' => ['mall.dashboard' => 'allow', 'store.view' => 'allow']]);
        $this->getJson($this->base)->assertForbidden();
        $this->postJson($this->base, $this->fields())->assertForbidden();
        $this->get('/admin/dashboard')->assertOk()->assertDontSee('id="adminVendorAccountFields"', false);
    }

    public function test_guests_cannot_manage_accounts_and_deleted_stores_cannot_receive_accounts(): void
    {
        $this->store->delete();
        $this->postJson($this->base, $this->fields())->assertUnprocessable()->assertJsonValidationErrors('store');
        Auth::guard('admin')->logout();
        $this->postJson($this->base, $this->fields())->assertUnauthorized();
        $this->get('/vendor/dashboard')->assertRedirect('/vendor/index.html');
        $this->get('/vendor/security.html')->assertRedirect('/vendor/index.html');
        $this->get('/vendor/index.html')->assertOk()->assertSee('vendorLoginTemplate')->assertDontSee('My SQL store');
    }

    public function test_vendor_enters_with_a_password_and_may_enable_two_factor_from_settings(): void
    {
        $vendor = $this->vendor();
        $this->login($vendor)->assertOk()->assertJsonPath('two_factor_setup_required', false)->assertJsonPath('redirect_url', '/vendor/dashboard');
        $this->get('/vendor/index.html')->assertRedirect('/vendor/dashboard');
        $this->get('/vendor/dashboard')->assertOk();
        $this->getJson('/vendor/dashboard')->assertOk();
        $this->get('/vendor/security.html')->assertOk()->assertSee('vendorSecurity')->assertSee('My SQL store');
        $this->postJson('/auth/vendor/two-factor', ['password' => 'incorrect'])->assertUnprocessable();
        $this->postJson('/auth/vendor/two-factor', ['password' => $this->password])->assertOk()->assertJsonStructure(['qr_code'])->assertDontSee('recovery_codes');
        $this->postJson('/auth/vendor/two-factor/confirm', ['code' => 'bad'])->assertUnprocessable();
        $vendor->refresh();
        $this->get('/vendor/dashboard')->assertOk(); // Unconfirmed enrollment remains optional.
        $code = app(Google2FA::class)->getCurrentOtp(Crypt::decrypt($vendor->two_factor_secret));
        $this->postJson('/auth/vendor/two-factor/confirm', ['code' => $code])->assertOk()->assertJsonCount(8, 'recovery_codes');
        $this->get('/vendor/dashboard')->assertOk()->assertViewHas('vendorStore', fn ($store) => $store['id'] === (string) $this->store->id);
        $this->assertTrue($vendor->fresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_enabled_vendor_requires_challenge_and_recovery_codes_are_one_use(): void
    {
        $vendor = $this->vendor(true);
        $code = $vendor->recoveryCodes()[0];
        $this->login($vendor)->assertOk()->assertJsonPath('two_factor_required', true);
        $this->get('/vendor/two-factor-challenge.html')->assertOk()->assertSee('vendorChallenge');
        $this->getJson('/vendor/dashboard')->assertUnauthorized();
        $this->postJson('/auth/vendor/two-factor-challenge', ['recovery_code' => $code])->assertOk()->assertJsonPath('redirect_url', '/vendor/dashboard');
        $this->get('/vendor/dashboard')->assertOk()->assertDontSee($vendor->two_factor_secret);
        $this->postJson('/auth/logout');
        $this->login($vendor)->assertOk()->assertJsonPath('two_factor_required', true);
        $this->postJson('/auth/vendor/two-factor-challenge', ['recovery_code' => $code])->assertUnprocessable();
        $this->postJson('/auth/vendor/two-factor-challenge', ['recovery_code' => $vendor->fresh()->recoveryCodes()[0]])->assertOk();
    }

    public function test_vendor_can_disable_optional_two_factor_only_with_current_password_and_verified_session(): void
    {
        $vendor = $this->vendor(true);
        $this->signedVendor($vendor);
        $secret = $vendor->two_factor_secret;
        $this->deleteJson('/auth/customer/two-factor', ['password' => $this->password])->assertForbidden();
        $this->deleteJson('/auth/vendor/two-factor', ['password' => 'wrong-password'])->assertUnprocessable();
        $this->assertSame($secret, $vendor->fresh()->two_factor_secret);
        $this->deleteJson('/auth/vendor/two-factor', ['password' => $this->password])->assertOk();
        $this->assertFalse($vendor->fresh()->hasEnabledTwoFactorAuthentication());
        $this->assertNull($vendor->fresh()->two_factor_secret);
        $this->login($vendor->fresh())->assertOk()->assertJsonPath('two_factor_enabled', false)->assertJsonPath('redirect_url', '/vendor/dashboard');
        $this->get('/vendor/dashboard')->assertOk();
    }

    public function test_unverified_enabled_vendor_cannot_access_recovery_management_or_dashboard(): void
    {
        $vendor = $this->vendor(true);
        $this->signedVendor($vendor, false);
        $this->deleteJson('/auth/vendor/two-factor', ['password' => $this->password])->assertUnauthorized();
        $this->assertTrue($vendor->fresh()->hasEnabledTwoFactorAuthentication());
        $this->signedVendor($vendor, false);
        $this->get('/vendor/security.html')->assertRedirect('/vendor/index.html');
        $this->signedVendor($vendor, false);
        $this->get('/vendor/dashboard')->assertRedirect('/vendor/index.html');
        $this->signedVendor($vendor, false);
        $this->postJson('/auth/vendor/two-factor/recovery-codes', ['password' => $this->password])->assertUnauthorized();
    }

    public function test_vendor_dashboard_and_store_routes_are_bound_to_the_authenticated_account(): void
    {
        $vendor = $this->vendor(true);
        $other = $this->mall->stores()->create(['name' => 'Secret Other Store', 'slug' => 'another', 'status' => 'active']);
        $this->signedVendor($vendor);
        $this->get('/vendor/dashboard?store='.$other->id)->assertOk()->assertViewHas('vendorStore', fn ($data) => $data['id'] === (string) $this->store->id)
            ->assertDontSee('Secret Other Store')->assertDontSee('two_factor_secret')->assertDontSee($vendor->password);
        $this->getJson('/user/stores/'.$other->id)->assertNotFound();
        $this->getJson('/user/stores/'.$this->store->id)->assertOk();
        $this->get('/customer/account.html')->assertForbidden();
        $this->get('/admin/dashboard')->assertOk(); // The independently authenticated manager guard remains scoped.
    }

    public function test_account_changes_revoke_old_vendor_sessions_and_preserve_the_confirmed_factor(): void
    {
        $vendor = $this->vendor(true);
        $secret = $vendor->two_factor_secret;
        $this->signedVendor($vendor);
        $this->get('/vendor/dashboard')->assertOk();
        $this->actingAs($this->manager, 'admin');
        $this->putJson($this->base.'/'.$vendor->id, ['name' => 'Updated', 'email' => $vendor->email, 'status' => 'active', 'version' => 1])->assertOk();
        // A new HTTP request hydrates the account again, retaining the old session version.
        Auth::guard('web')->setUser($vendor->fresh());
        $this->getJson('/auth/vendor/session')->assertUnauthorized();
        $this->assertSame($secret, $vendor->fresh()->two_factor_secret);
        $this->login($vendor->fresh())->assertOk()->assertJsonPath('two_factor_required', true);
    }

    public function test_account_edit_invalidates_a_pending_challenge_without_consuming_a_recovery_code(): void
    {
        $vendor = $this->vendor(true);
        $recovery = $vendor->recoveryCodes()[0];
        $this->login($vendor)->assertOk();
        $this->actingAs($this->manager, 'admin');
        $this->putJson($this->base.'/'.$vendor->id, ['name' => 'Updated', 'email' => $vendor->email, 'status' => 'active', 'version' => 1])->assertOk();
        $this->postJson('/auth/vendor/two-factor-challenge', ['recovery_code' => $recovery])->assertUnprocessable();
        $this->assertContains($recovery, $vendor->fresh()->recoveryCodes());
    }

    public function test_inactive_account_store_and_mall_each_block_vendor_login(): void
    {
        $vendor = $this->vendor();
        $vendor->update(['status' => 'inactive']);
        $this->login($vendor)->assertUnprocessable();
        $vendor->update(['status' => 'active']);
        $this->store->update(['status' => 'inactive']);
        $this->login($vendor)->assertUnprocessable();
        $this->store->update(['status' => 'active']);
        $this->mall->update(['status' => 'inactive']);
        $this->login($vendor)->assertUnprocessable();
        $this->mall->update(['status' => 'active']);
        $this->login($vendor)->assertOk()->assertJsonPath('redirect_url', '/vendor/dashboard');
    }
}
