<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Mall;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class OwnerPagesTest extends TestCase
{
    use RefreshDatabase;

    private string $password = 'Private-owner-password-123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function owner(bool $enabled = false): Admin
    {
        $owner = new Admin;
        $owner->fill(['name' => 'Owner', 'email' => 'owner@example.com', 'password' => $this->password, 'status' => 'active']);
        $owner->forceFill(['super_admin' => true])->save();
        $owner->roles()->sync([Role::where('name', 'owner')->value('id')]);
        if ($enabled) {
            app(EnableTwoFactorAuthentication::class)($owner);
            $owner->forceFill(['two_factor_confirmed_at' => now()])->save();
        }

        return $owner;
    }

    private function login(Admin $owner)
    {
        return $this->postJson('/auth/owner/login', ['email' => $owner->email, 'password' => $this->password]);
    }

    public function test_owner_entry_keeps_the_lamp_frame_and_static_html_cannot_bypass_laravel(): void
    {
        $this->get('/owner')->assertRedirect('/owner/index.html');
        $this->get('/owner/')->assertRedirect('/owner/index.html');
        $this->get('/owner/index.html')->assertOk()->assertSee('owner.css', false)->assertSee('client.js', false);
        $this->get('/owner/neon-login.html')->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'")
            ->assertSee('id="cordBead"', false)->assertSee('id="ownerPin"', false)->assertSee('name="_token"', false)
            ->assertDontSee('والرمز <bdi>demo', false);
        $this->assertFileDoesNotExist(public_path('owner/index.html'));
        $this->assertFileDoesNotExist(public_path('owner/neon-login.html'));
    }

    public function test_an_old_demo_session_and_demo_credentials_never_grant_owner_access(): void
    {
        $this->withSession(['nexora.phase8.owner-session' => 'demo'])->get('/owner/dashboard')->assertRedirect('/owner/index.html');
        $this->get('/owner/security.html')->assertRedirect('/owner/index.html');
        $this->getJson('/owner/dashboard')->assertUnauthorized();
        $this->postJson('/auth/owner/login', ['email' => 'owner@nexora.demo', 'password' => 'demo'])->assertUnprocessable();
        $this->postJson('/owner/index.html', ['user' => 'owner', 'pin' => 'demo'])->assertStatus(405);
        $this->get('/owner/two-factor-challenge.html')->assertRedirect('/owner/index.html');
        $this->assertGuest('admin');
    }

    public function test_password_login_requires_enrollment_and_confirmation_before_the_dashboard(): void
    {
        $owner = $this->owner();
        $this->login($owner)->assertOk()->assertJsonPath('two_factor_setup_required', true)->assertJsonPath('redirect_url', '/owner/security.html');
        $this->get('/owner/index.html')->assertRedirect('/owner/security.html');
        $this->get('/owner/dashboard')->assertRedirect('/owner/security.html');
        $this->getJson('/owner/dashboard')->assertStatus(423);
        $this->get('/owner/security.html')->assertOk()->assertSee('id="ownerCodeGroup"', false);
        $this->postJson('/auth/owner/two-factor', ['password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/auth/owner/two-factor', ['password' => $this->password])->assertOk()->assertJsonStructure(['qr_code']);
        $owner->refresh();
        $code = app(Google2FA::class)->getCurrentOtp(Crypt::decrypt($owner->two_factor_secret));
        $this->postJson('/auth/owner/two-factor/confirm', ['code' => $code])->assertOk()->assertJsonCount(8, 'recovery_codes');
        $this->get('/owner/dashboard')->assertOk()->assertSee('dashboard', false)->assertDontSee($owner->password, false);
        $this->getJson('/admin/dashboard/roles')->assertOk();
        $this->get('/owner/index.html')->assertRedirect('/owner/dashboard');
        $this->deleteJson('/auth/owner/two-factor', ['password' => $this->password])->assertForbidden();
    }

    public function test_enabled_two_factor_waits_for_a_challenge_and_consumes_recovery_codes(): void
    {
        $owner = $this->owner(true);
        $codes = $owner->recoveryCodes();
        $this->login($owner)->assertOk()->assertJsonPath('two_factor_required', true);
        $this->assertGuest('admin');
        $this->get('/owner/two-factor-challenge.html')->assertOk()->assertSee('name="recovery_code"', false);
        $this->get('/owner/dashboard')->assertRedirect('/owner/index.html');
        $this->postJson('/auth/owner/two-factor-challenge', ['recovery_code' => 'invalid'])->assertUnprocessable();
        $this->postJson('/auth/owner/two-factor-challenge', ['recovery_code' => $codes[0]])
            ->assertOk()->assertJsonPath('redirect_url', '/owner/dashboard');
        $this->get('/owner/dashboard')->assertOk();
        $this->assertNotContains($codes[0], $owner->fresh()->recoveryCodes());
        $this->postJson('/auth/logout')->assertOk();
        $this->get('/owner/dashboard')->assertRedirect('/owner/index.html');
        $this->login($owner);
        $this->postJson('/auth/owner/two-factor-challenge', ['recovery_code' => $codes[0]])->assertUnprocessable();
    }

    public function test_recovery_management_requires_verified_two_factor_and_a_fresh_password(): void
    {
        $owner = $this->owner(true);
        $this->actingAs($owner, 'admin')->get('/owner/security.html')->assertRedirect('/owner/index.html');
        $this->assertGuest('admin');
        $this->actingAs($owner, 'admin')->withSession(['nexora.two_factor.admin' => (string) $owner->id]);
        $this->get('/owner/security.html')->assertOk()->assertSee('أكواد استرداد المالك');
        $old = $owner->recoveryCodes();
        $this->postJson('/auth/owner/two-factor/recovery-codes', ['password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/auth/owner/two-factor/recovery-codes', ['password' => $this->password])->assertOk()->assertJsonCount(8, 'recovery_codes');
        $this->assertSame([], array_intersect($old, $owner->fresh()->recoveryCodes()));
    }

    public function test_a_remembered_session_without_two_factor_proof_cannot_render_the_dashboard(): void
    {
        $owner = $this->owner(true);
        $this->actingAs($owner, 'admin')->get('/owner/dashboard')->assertRedirect('/owner/index.html');
        $this->assertGuest('admin');
    }

    public function test_customers_and_mall_managers_cannot_enter_the_owner_portal(): void
    {
        $customer = User::create(['name' => 'Customer', 'email' => 'customer@example.com', 'password' => $this->password]);
        $customer->roles()->sync([Role::where('name', 'customer')->value('id')]);
        $this->actingAs($customer, 'web')->get('/owner/dashboard')->assertRedirect('/owner/index.html');
        $mall = Mall::create(['name' => 'Mall', 'slug' => 'mall', 'city' => 'حلب']);
        $manager = Admin::create(['name' => 'Manager', 'email' => 'manager@example.com', 'password' => $this->password, 'mall_id' => $mall->id, 'status' => 'active']);
        $manager->roles()->sync([Role::where('name', 'mall_manager')->value('id')]);
        $this->actingAs($manager, 'admin')->get('/owner/dashboard')->assertForbidden();
        $this->get('/owner/security.html')->assertForbidden();
    }

    public function test_expired_or_suspended_owner_challenges_cannot_be_completed(): void
    {
        $owner = $this->owner(true);
        $this->login($owner);
        $pending = session('nexora.login');
        $pending['expires_at'] = now()->subMinute()->timestamp;
        $this->withSession(['nexora.login' => $pending])->get('/owner/two-factor-challenge.html')->assertRedirect('/owner/index.html');
        $this->login($owner);
        $owner->update(['status' => 'inactive']);
        $this->postJson('/auth/owner/two-factor-challenge', ['recovery_code' => $owner->recoveryCodes()[0]])->assertUnprocessable();
        $this->assertGuest('admin');
    }

    public function test_owner_bootstrap_is_escaped_and_does_not_expose_credentials(): void
    {
        $owner = $this->owner(true);
        $owner->update(['name' => '</script><script>alert(1)</script>']);
        $this->actingAs($owner, 'admin')->withSession(['nexora.two_factor.admin' => (string) $owner->id])
            ->get('/owner/dashboard')->assertOk()->assertDontSee('</script><script>alert(1)</script>', false)
            ->assertDontSee($owner->password, false)->assertDontSee($owner->two_factor_secret, false);
    }
}
