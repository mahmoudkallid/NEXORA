<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Mall;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\MallSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class IdentityTest extends TestCase
{
    use RefreshDatabase;

    private string $password = 'Secure-password-123';

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function account(string $portal, bool $twoFactor = false): Admin|User
    {
        $number = ++$this->sequence;
        $mall = Mall::create(['name' => "Mall $number", 'slug' => "mall-$number", 'city' => 'الدانا', 'status' => 'active']);
        $data = ['name' => "Account $number", 'email' => "account$number@example.com", 'password' => $this->password, 'status' => 'active'];
        if (in_array($portal, ['owner', 'admin', 'fulfillment'], true)) {
            $user = new Admin;
            $user->fill($data + ['mall_id' => $portal === 'owner' ? null : $mall->id]);
            $user->forceFill(['super_admin' => $portal === 'owner'])->save();
        } else {
            if ($portal === 'vendor') {
                $store = Store::create(['mall_id' => $mall->id, 'name' => "Store $number", 'slug' => "store-$number", 'status' => 'active']);
                $data['store_id'] = $store->id;
            }
            $user = User::create($data);
        }
        $name = ['admin' => 'mall_manager', 'fulfillment' => 'officer'][$portal] ?? $portal;
        $user->roles()->sync([Role::where('name', $name)->firstOrFail()->id]);
        if ($twoFactor) {
            app(EnableTwoFactorAuthentication::class)($user);
            $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        }

        return $user;
    }

    private function verified(Admin|User $user): void
    {
        $guard = $user instanceof Admin ? 'admin' : 'web';
        $this->actingAs($user, $guard)->withSession(["nexora.two_factor.$guard" => (string) $user->id]);
    }

    private function credentials(Admin|User $user): array
    {
        return ['email' => $user->email, 'password' => $this->password];
    }

    public function test_registration_creates_only_a_customer_and_ignores_privileged_input(): void
    {
        $this->postJson('/auth/customer/register', [
            'name' => 'زبون جديد', 'email' => 'CUSTOMER@EXAMPLE.COM',
            'password' => $this->password, 'password_confirmation' => $this->password,
            'roles' => [Role::where('name', 'owner')->value('id')], 'super_admin' => true, 'store_id' => 999, 'status' => 'inactive',
        ])->assertOk()->assertJsonPath('portal', 'customer')->assertJsonPath('two_factor_setup_required', false);
        $user = User::firstOrFail();
        $this->assertTrue(Hash::check($this->password, $user->password));
        $this->assertSame('customer@example.com', $user->email);
        $this->assertNull($user->store_id);
        $this->assertSame('active', $user->status);
        $this->assertSame(['customer'], $user->roles->pluck('name')->all());
        $this->assertDatabaseCount('admins', 0);
        $this->postJson('/auth/owner/register', [])->assertNotFound();
    }

    public function test_invalid_password_inactive_account_and_wrong_portal_are_rejected(): void
    {
        $user = $this->account('customer');
        $this->postJson('/auth/customer/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/auth/vendor/login', $this->credentials($user))->assertUnprocessable();
        $user->update(['status' => 'inactive']);
        $this->postJson('/auth/customer/login', $this->credentials($user))->assertUnprocessable();
        $this->assertGuest('web');
    }

    public function test_guards_do_not_confuse_admin_and_user_with_matching_ids(): void
    {
        $owner = $this->account('owner');
        $customer = $this->account('customer');
        $this->assertSame($owner->id, $customer->id);
        $this->postJson('/auth/owner/login', $this->credentials($customer))->assertUnprocessable();
        $this->postJson('/auth/customer/login', $this->credentials($owner))->assertUnprocessable();
        $this->postJson('/auth/customer/login', $this->credentials($customer))->assertOk();
        $this->getJson('/auth/owner/session')->assertUnauthorized();
        $this->getJson('/admin/dashboard/roles')->assertUnauthorized();
    }

    public function test_enabled_two_factor_never_authenticates_at_the_password_step(): void
    {
        $user = $this->account('vendor', true);
        $this->postJson('/auth/vendor/login', $this->credentials($user))->assertOk()->assertJsonPath('two_factor_required', true);
        $this->assertGuest('web');
        $this->getJson('/user/stores/'.$user->store_id)->assertUnauthorized();
        $code = app(Google2FA::class)->getCurrentOtp(Crypt::decrypt($user->two_factor_secret));
        $this->postJson('/auth/customer/two-factor-challenge', ['code' => $code])->assertUnprocessable();
        $this->postJson('/auth/vendor/two-factor-challenge', ['code' => $code])->assertOk()->assertJsonPath('portal', 'vendor');
        $this->assertAuthenticatedAs($user, 'web');
        $this->getJson('/user/stores/'.$user->store_id)->assertOk();
    }

    public function test_recovery_codes_are_consumed_and_cannot_be_replayed(): void
    {
        $owner = $this->account('owner', true);
        $codes = $owner->recoveryCodes();
        $this->postJson('/auth/owner/login', $this->credentials($owner))->assertOk();
        $this->postJson('/auth/owner/two-factor-challenge', ['recovery_code' => $codes[0]])->assertOk();
        $this->assertNotContains($codes[0], $owner->fresh()->recoveryCodes());
        $this->postJson('/auth/logout')->assertOk();
        $this->postJson('/auth/owner/login', $this->credentials($owner))->assertOk();
        $this->postJson('/auth/owner/two-factor-challenge', ['recovery_code' => $codes[0]])->assertUnprocessable();
        $this->assertGuest('admin');
        $this->postJson('/auth/owner/two-factor-challenge', ['recovery_code' => $codes[1]])->assertOk();
    }

    public function test_expired_challenges_and_blocking_after_password_validation_cannot_login(): void
    {
        $user = $this->account('vendor', true);
        $this->postJson('/auth/vendor/login', $this->credentials($user));
        $pending = session('nexora.login');
        $pending['expires_at'] = now()->subMinute()->timestamp;
        $this->withSession(['nexora.login' => $pending])->postJson('/auth/vendor/two-factor-challenge', ['recovery_code' => $user->recoveryCodes()[0]])->assertUnprocessable();
        $this->postJson('/auth/vendor/login', $this->credentials($user));
        $user->update(['status' => 'inactive']);
        $this->postJson('/auth/vendor/two-factor-challenge', ['recovery_code' => $user->recoveryCodes()[0]])->assertUnprocessable();
        $this->assertGuest('web');
    }

    public function test_required_owner_must_confirm_two_factor_before_work_access(): void
    {
        $this->assertFalse($this->account('fulfillment')->requiresTwoFactor());
        $owner = $this->account('owner');
        $this->postJson('/auth/owner/login', $this->credentials($owner))->assertOk()->assertJsonPath('two_factor_setup_required', true);
        $this->getJson('/owner/malls')->assertStatus(423);
        $this->postJson('/auth/owner/two-factor', ['password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/auth/owner/two-factor', ['password' => $this->password])->assertOk()->assertJsonStructure(['qr_code']);
        $owner->refresh();
        $this->assertStringNotContainsString(Crypt::decrypt($owner->two_factor_secret), $owner->two_factor_secret);
        $this->assertFalse($owner->hasEnabledTwoFactorAuthentication());
        $code = app(Google2FA::class)->getCurrentOtp(Crypt::decrypt($owner->two_factor_secret));
        $this->postJson('/auth/owner/two-factor/confirm', ['code' => $code])->assertOk()->assertJsonCount(8, 'recovery_codes');
        $this->getJson('/owner/malls')->assertOk();
        $this->deleteJson('/auth/owner/two-factor', ['password' => $this->password])->assertForbidden();
    }

    public function test_a_session_without_a_verified_factor_cannot_bypass_using_remembered_authentication(): void
    {
        $user = $this->account('vendor', true);
        $this->actingAs($user, 'web');
        $this->getJson('/user/stores/'.$user->store_id)->assertUnauthorized();
        $this->assertGuest('web');
    }

    public function test_regenerating_recovery_codes_requires_password_and_invalidates_previous_codes(): void
    {
        $user = $this->account('customer', true);
        $oldCodes = $user->recoveryCodes();
        $this->verified($user);
        $this->postJson('/auth/customer/two-factor/recovery-codes', ['password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/auth/customer/two-factor/recovery-codes', ['password' => $this->password])->assertOk()->assertJsonCount(8, 'recovery_codes');
        $this->assertSame([], array_intersect($oldCodes, $user->fresh()->recoveryCodes()));
        $this->deleteJson('/auth/customer/two-factor', ['password' => $this->password])->assertOk();
        $this->assertNull($user->fresh()->two_factor_secret);
        $this->assertNull($user->fresh()->two_factor_confirmed_at);
    }

    public function test_managers_and_vendors_can_only_read_their_own_scoped_records(): void
    {
        $manager = $this->account('admin', true);
        $vendor = $this->account('vendor', true);
        $ownStore = Store::create(['mall_id' => $manager->mall_id, 'name' => 'Own store', 'slug' => 'own', 'status' => 'active']);
        $this->verified($manager);
        $this->getJson('/admin/dashboard/stores')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $ownStore->id);
        $this->getJson('/admin/dashboard/stores/'.$vendor->store_id)->assertNotFound();
        $this->getJson('/admin/dashboard/roles')->assertForbidden();
        $this->verified($vendor);
        $this->getJson('/user/stores/'.$vendor->store_id)->assertOk();
        $this->getJson('/user/stores/'.$ownStore->id)->assertNotFound();
    }

    public function test_inactive_or_archived_store_and_mall_block_vendor_login(): void
    {
        $vendor = $this->account('vendor');
        $store = $vendor->store;
        $store->update(['status' => 'inactive']);
        $this->postJson('/auth/vendor/login', $this->credentials($vendor))->assertUnprocessable();
        $store->update(['status' => 'active']);
        $store->mall->update(['status' => 'inactive']);
        $this->postJson('/auth/vendor/login', $this->credentials($vendor))->assertUnprocessable();
        $store->mall->update(['status' => 'active']);
        $store->delete();
        $this->postJson('/auth/vendor/login', $this->credentials($vendor))->assertUnprocessable();
    }

    public function test_owner_has_global_scope_but_cannot_assign_an_admin_role_to_a_customer(): void
    {
        $owner = $this->account('owner', true);
        $customer = $this->account('customer');
        $this->verified($owner);
        $this->getJson('/admin/dashboard/malls')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/admin/dashboard/roles')->assertOk()->assertJsonCount(5, 'roles');
        $role = Role::where('name', 'mall_manager')->firstOrFail();
        $this->putJson('/admin/dashboard/accounts/web/'.$customer->id.'/roles', ['roles' => [$role->id]])->assertUnprocessable();
        $this->assertSame(['customer'], $customer->fresh()->roles->pluck('name')->all());
    }

    public function test_owner_can_update_known_abilities_and_rejects_unknown_codes(): void
    {
        $owner = $this->account('owner', true);
        $this->verified($owner);
        $role = Role::where('name', 'vendor')->firstOrFail();
        $this->putJson('/admin/dashboard/roles/'.$role->id, ['abilities' => ['unknown.ability' => 'allow']])->assertUnprocessable();
        $this->putJson('/admin/dashboard/roles/'.$role->id, ['abilities' => ['store.view' => 'allow', 'wallet.view' => 'inherit']])->assertOk();
        $this->assertSame(['store.view'], $role->abilities()->pluck('ability')->all());
    }

    public function test_suspended_sessions_are_denied_and_credentials_are_hidden(): void
    {
        $user = $this->account('customer', true);
        $this->verified($user);
        $this->getJson('/auth/customer/session')->assertOk()->assertJsonMissingPath('user.password')->assertJsonMissingPath('user.two_factor_secret');
        $this->assertArrayNotHasKey('two_factor_secret', $user->toArray());
        $user->update(['status' => 'inactive']);
        $this->getJson('/auth/customer/session')->assertForbidden();
    }

    public function test_seeders_are_repeatable_and_do_not_create_shared_password_accounts(): void
    {
        $vendorRole = Role::where('name', 'vendor')->firstOrFail();
        $vendorRole->updateWithAbilities(['name' => 'vendor', 'abilities' => ['wallet.view' => 'deny']]);
        $this->seed([RoleSeeder::class, MallSeeder::class]);
        $this->seed([RoleSeeder::class, MallSeeder::class]);
        $this->assertDatabaseCount('roles', 5);
        $this->assertDatabaseCount('malls', 1);
        $this->assertDatabaseCount('admins', 0);
        $this->assertDatabaseCount('users', 0);
        $this->assertSame('deny', $vendorRole->abilities()->where('ability', 'wallet.view')->value('type'));
    }

    public function test_a_totp_cannot_be_reused_for_a_second_login(): void
    {
        $user = $this->account('customer', true);
        $code = app(Google2FA::class)->getCurrentOtp(Crypt::decrypt($user->two_factor_secret));
        $this->postJson('/auth/customer/login', $this->credentials($user))->assertOk();
        $this->postJson('/auth/customer/two-factor-challenge', ['code' => $code])->assertOk();
        $this->postJson('/auth/logout')->assertOk();
        $this->postJson('/auth/customer/login', $this->credentials($user))->assertOk();
        $this->postJson('/auth/customer/two-factor-challenge', ['code' => $code])->assertUnprocessable();
        $this->assertGuest('web');
    }

    public function test_owner_can_assign_an_appropriate_role_without_creating_cross_guard_assignments(): void
    {
        $owner = $this->account('owner', true);
        $manager = $this->account('admin');
        $this->verified($owner);
        $officer = Role::where('name', 'officer')->firstOrFail();
        $this->putJson('/admin/dashboard/accounts/admin/'.$manager->id.'/roles', ['roles' => [$officer->id]])->assertOk();
        $this->assertSame(['officer'], $manager->fresh()->roles->pluck('name')->all());
        $this->assertTrue($manager->fresh()->canEnterPortal('fulfillment'));
        $this->assertFalse($manager->fresh()->canEnterPortal('admin'));
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/auth/customer/login', ['email' => 'missing@example.com', 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->postJson('/auth/customer/login', ['email' => 'missing@example.com', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_csrf_is_required_outside_the_testing_environment(): void
    {
        $this->app['env'] = 'local';
        $this->postJson('/auth/customer/register', ['name' => 'Bad request'])->assertStatus(419);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_owner_creation_command_hashes_a_private_password_and_assigns_the_owner_role(): void
    {
        $this->artisan('nexora:create-owner')
            ->expectsQuestion('اسم مالك المنصة', 'Mahmoud')
            ->expectsQuestion('البريد الإلكتروني', 'owner@example.com')
            ->expectsQuestion('كلمة المرور من 12 محرفًا على الأقل', $this->password)
            ->expectsQuestion('تأكيد كلمة المرور', $this->password)
            ->assertSuccessful();
        $owner = Admin::firstOrFail();
        $this->assertTrue($owner->super_admin);
        $this->assertTrue(Hash::check($this->password, $owner->password));
        $this->assertSame(['owner'], $owner->roles->pluck('name')->all());
    }
}
