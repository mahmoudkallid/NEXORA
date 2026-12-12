<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;
use Tests\TestCase;

class CustomerPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function customer(string $email = 'customer@example.com'): User
    {
        $user = User::create(['name' => 'Customer', 'email' => $email, 'password' => 'Private-password-123']);
        $user->roles()->sync([Role::where('name', 'customer')->value('id')]);

        return $user;
    }

    public function test_approved_login_card_is_rendered_by_blade_with_csrf_and_server_actions(): void
    {
        $this->get('/customer/auth.html')->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('id="authCard"', false)->assertSee('id="signupForm"', false)
            ->assertSee('name="_token"', false)->assertSee('/auth/customer/register', false)
            ->assertSee('/auth/customer/login', false)->assertDontSee('legacyDialog', false)
            ->assertDontSee('لا يتم حفظ كلمات المرور', false);
    }

    public function test_guest_pages_are_protected_before_rendering_and_cart_remains_public(): void
    {
        foreach (['account', 'checkout', 'orders', 'tracking', 'success', 'security'] as $page) {
            $this->get('/customer/'.$page.'.html')->assertRedirect('/customer/auth.html');
            $this->getJson('/customer/'.$page.'.html')->assertUnauthorized();
            $this->assertFileDoesNotExist(public_path('customer/'.$page.'.html'));
        }
        $this->get('/customer/cart.html')->assertOk();
        $this->get('/customer/not-a-page.html')->assertNotFound();
    }

    public function test_registration_profile_reload_and_logout_form_a_real_server_session(): void
    {
        $this->postJson('/auth/customer/register', [
            'name' => 'Mahmoud', 'email' => 'MAHMOUD@EXAMPLE.COM',
            'password' => 'Private-password-123', 'password_confirmation' => 'Private-password-123',
        ])->assertOk()->assertJsonPath('redirect_url', '/customer/account.html');
        $user = User::firstOrFail();
        $this->assertTrue(Hash::check('Private-password-123', $user->password));
        $this->get('/customer/account.html')->assertOk()->assertSee('mahmoud@example.com', false)
            ->assertDontSee($user->password, false);
        $this->patchJson('/customer/profile', [
            'name' => 'New name', 'phone' => '+963912345678', 'city' => 'حلب', 'area' => 'الفرقان',
            'addresses' => ['حلب، الفرقان، شارع الجامعة'],
        ])->assertOk()->assertJsonPath('user.name', 'New name')->assertJsonPath('user.addresses.0', 'حلب، الفرقان، شارع الجامعة');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'city' => 'حلب', 'name' => 'New name']);
        $this->get('/customer/account.html')->assertOk()->assertSee('New name', false);
        $this->postJson('/auth/logout')->assertOk();
        $this->get('/customer/account.html')->assertRedirect('/customer/auth.html');
        $this->patchJson('/customer/profile', ['name' => 'Unauthorized'])->assertUnauthorized();
        $this->postJson('/auth/customer/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertUnprocessable();
        $this->assertGuest('web');
    }

    public function test_intended_customer_page_survives_login_without_allowing_external_redirects(): void
    {
        $user = $this->customer();
        $this->get('/customer/orders.html?id=NX-123')->assertRedirect('/customer/auth.html');
        $this->postJson('/auth/customer/login', ['email' => $user->email, 'password' => 'Private-password-123'])
            ->assertOk()->assertJsonPath('redirect_url', '/customer/orders.html?id=NX-123');
        $this->postJson('/auth/logout');
        $this->withSession(['nexora.customer.intended' => 'https://example.org/steal'])
            ->postJson('/auth/customer/login', ['email' => $user->email, 'password' => 'Private-password-123'])
            ->assertOk()->assertJsonPath('redirect_url', '/customer/account.html');
    }

    public function test_profile_updates_only_the_authenticated_account_and_ignore_privileged_fields(): void
    {
        $customer = $this->customer();
        $other = $this->customer('other@example.com');
        $this->actingAs($customer, 'web')->patchJson('/customer/profile', [
            'id' => $other->id, 'name' => 'Only my name', 'email' => $other->email,
            'store_id' => 999, 'status' => 'inactive', 'password' => 'Unwanted-change-123', 'super_admin' => true,
        ])->assertOk();
        $this->assertSame('Customer', $other->fresh()->name);
        $customer->refresh();
        $this->assertSame('Only my name', $customer->name);
        $this->assertSame('customer@example.com', $customer->email);
        $this->assertNull($customer->store_id);
        $this->assertSame('active', $customer->status);
        $this->assertTrue(Hash::check('Private-password-123', $customer->password));
        $this->patchJson('/customer/profile', ['addresses' => array_fill(0, 11, 'Repeated address')])->assertUnprocessable();
        $this->patchJson('/customer/profile', ['addresses' => ['short' => 'Wrong array shape']])->assertUnprocessable();
        $this->patchJson('/customer/profile', ['name' => 'A', 'phone' => str_repeat('1', 31)])->assertUnprocessable();
    }

    public function test_admin_guard_alone_and_suspended_customer_cannot_open_customer_pages(): void
    {
        $admin = new Admin;
        $admin->fill(['name' => 'Owner', 'email' => 'owner@example.com', 'password' => 'Private-password-123']);
        $admin->forceFill(['super_admin' => true])->save();
        $this->actingAs($admin, 'admin')->get('/customer/account.html')->assertRedirect('/customer/auth.html');
        $user = $this->customer();
        $user->update(['status' => 'inactive']);
        $this->actingAs($user, 'web')->get('/customer/account.html')->assertForbidden();
    }

    public function test_customer_two_factor_challenge_and_recovery_complete_before_protected_pages(): void
    {
        $user = $this->customer();
        app(EnableTwoFactorAuthentication::class)($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->get('/customer/two-factor-challenge.html')->assertRedirect('/customer/auth.html');
        $this->postJson('/auth/customer/login', ['email' => $user->email, 'password' => 'Private-password-123'])
            ->assertOk()->assertJsonPath('two_factor_required', true);
        $this->get('/customer/two-factor-challenge.html')->assertOk()->assertSee('id="challengeForm"', false);
        $this->get('/customer/account.html')->assertRedirect('/customer/auth.html');
        $this->postJson('/auth/customer/two-factor-challenge', ['recovery_code' => $user->recoveryCodes()[0]])->assertOk();
        $this->get('/customer/security.html')->assertOk()->assertSee('مفعّل لحسابك')->assertDontSee($user->two_factor_secret, false);
        $this->get('/customer/auth.html')->assertRedirect('/customer/account.html');
    }

    public function test_remembered_customer_session_without_two_factor_proof_returns_to_login(): void
    {
        $user = $this->customer();
        app(EnableTwoFactorAuthentication::class)($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($user, 'web')->get('/customer/account.html')->assertRedirect('/customer/auth.html');
        $this->assertGuest('web');
    }

    public function test_session_bootstrap_escapes_untrusted_names_and_never_embeds_credentials(): void
    {
        $user = $this->customer();
        $user->update(['name' => '</script><script>alert(1)</script>']);
        $response = $this->actingAs($user, 'web')->get('/customer/account.html');
        $response->assertOk()->assertDontSee('</script><script>alert(1)</script>', false)
            ->assertDontSee($user->password, false)->assertSee('NexoraCustomer', false);
    }
}
