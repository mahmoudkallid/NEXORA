<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Mall;
use App\Models\Store;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class MallManagersTest extends TestCase
{
    use RefreshDatabase;

    private string $password = 'Private-manager-password-123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function mall(string $slug = 'mall-a'): Mall
    {
        return Mall::create(['name' => $slug === 'mall-a' ? 'مول الاختبار' : 'مول آخر', 'slug' => $slug, 'city' => 'حلب', 'status' => 'active']);
    }

    private function enable(Admin $user): void
    {
        app(EnableTwoFactorAuthentication::class)($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
    }

    private function owner(bool $manage = true, bool $enabled = true): Admin
    {
        $owner = Admin::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => $this->password, 'status' => 'active']);
        $role = Role::where('name', 'owner')->firstOrFail();
        if (! $manage) {
            $role->updateWithAbilities(['name' => 'owner', 'abilities' => ['platform.view' => 'allow', 'mall.view' => 'allow']]);
        }
        $owner->roles()->sync([$role->id]);
        if ($enabled) {
            $this->enable($owner);
        }
        $this->actingAs($owner, 'admin')->withSession(['nexora.two_factor.admin' => (string) $owner->id]);

        return $owner;
    }

    private function manager(Mall $mall, bool $enabled = false): Admin
    {
        $manager = Admin::create(['name' => 'مدير الاختبار', 'email' => 'manager@example.test', 'password' => $this->password, 'status' => 'active', 'mall_id' => $mall->id]);
        $manager->forceFill(['version' => 1])->save();
        $manager->roles()->sync([Role::where('name', 'mall_manager')->value('id')]);
        if ($enabled) {
            $this->enable($manager);
        }

        return $manager;
    }

    private function fields(array $changes = []): array
    {
        return array_replace(['name' => 'مدير جديد', 'email' => 'new-manager@example.test', 'password' => $this->password, 'password_confirmation' => $this->password, 'status' => 'active'], $changes);
    }

    private function login(Admin $manager)
    {
        return $this->postJson('/auth/admin/login', ['email' => $manager->email, 'password' => $this->password]);
    }

    public function test_owner_creates_only_a_scoped_manager_with_a_hashed_password_and_optional_two_factor(): void
    {
        $mall = $this->mall();
        $this->owner();
        $response = $this->postJson('/owner/malls/'.$mall->id.'/managers', $this->fields(['email' => 'NEW-Manager@example.test']))
            ->assertCreated()->assertJsonPath('manager.email', 'new-manager@example.test')->assertJsonPath('manager.version', 1)
            ->assertJsonPath('manager.twoFactorEnabled', false)->assertDontSee($this->password);
        $manager = Admin::findOrFail($response->json('manager.id'));
        $this->assertSame($mall->id, $manager->mall_id);
        $this->assertFalse($manager->super_admin);
        $this->assertSame(['mall_manager'], $manager->roles()->pluck('name')->all());
        $this->assertTrue(Hash::check($this->password, $manager->password));
        $this->assertFalse($manager->hasAbility('platform.view'));
        $this->getJson('/owner/malls/'.$mall->id.'/managers')->assertOk()->assertJsonCount(1, 'managers')
            ->assertDontSee($manager->password)->assertDontSee('two_factor_secret');
    }

    public function test_manager_creation_and_updates_require_owner_ability_and_verified_two_factor(): void
    {
        $mall = $this->mall();
        $this->postJson('/owner/malls/'.$mall->id.'/managers', $this->fields())->assertUnauthorized();
        $owner = $this->owner(enabled: false);
        $this->postJson('/owner/malls/'.$mall->id.'/managers', $this->fields())->assertStatus(423);
        $this->enable($owner);
        $role = Role::where('name', 'owner')->firstOrFail();
        $role->updateWithAbilities(['name' => 'owner', 'abilities' => ['platform.view' => 'allow', 'mall.view' => 'allow']]);
        $this->getJson('/owner/malls/'.$mall->id.'/managers')->assertForbidden();
        $this->postJson('/owner/malls/'.$mall->id.'/managers', $this->fields())->assertForbidden();
        $this->get('/owner/dashboard')->assertOk()->assertDontSee('id="ownerManagerForm"', false);
        $this->assertDatabaseCount('admins', 1);
    }

    public function test_privileged_fields_duplicate_emails_and_invalid_passwords_are_rejected(): void
    {
        $mall = $this->mall();
        $this->owner();
        foreach ([['super_admin' => true], ['roles' => [1]], ['mall_id' => 999], ['password' => 'short'], ['password_confirmation' => 'mismatch'], ['email' => 'owner@example.test'], ['email' => []], ['status' => 'blocked']] as $changes) {
            $this->postJson('/owner/malls/'.$mall->id.'/managers', $this->fields($changes))->assertUnprocessable();
        }
        $this->assertDatabaseCount('admins', 1);
    }

    public function test_owner_can_update_manager_identity_and_status_but_not_password_or_ownership(): void
    {
        $mall = $this->mall();
        $manager = $this->manager($mall, true);
        $this->owner();
        $fields = ['name' => 'اسم معدّل', 'email' => 'renamed@example.test', 'status' => 'inactive', 'version' => 1];
        $this->putJson('/owner/malls/'.$mall->id.'/managers/'.$manager->id, $fields)->assertOk()->assertJsonPath('manager.version', 2)->assertJsonPath('manager.status', 'inactive');
        $this->putJson('/owner/malls/'.$mall->id.'/managers/'.$manager->id, $fields)->assertConflict();
        $this->putJson('/owner/malls/'.$mall->id.'/managers/'.$manager->id, array_replace($fields, ['version' => 2, 'password' => 'replacement-password']))->assertUnprocessable();
        $this->assertTrue(Hash::check($this->password, $manager->fresh()->password));
        $this->assertSame($mall->id, $manager->fresh()->mall_id);
        $this->assertTrue($manager->fresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_managers_cannot_be_updated_through_another_mall_or_used_to_edit_the_owner(): void
    {
        $a = $this->mall();
        $b = $this->mall('mall-b');
        $manager = $this->manager($b);
        $owner = $this->owner();
        $fields = ['name' => 'Changed', 'email' => 'changed@example.test', 'status' => 'active', 'version' => 1];
        $this->putJson('/owner/malls/'.$a->id.'/managers/'.$manager->id, $fields)->assertNotFound();
        $this->putJson('/owner/malls/'.$a->id.'/managers/'.$owner->id, $fields)->assertNotFound();
        $this->getJson('/owner/malls/'.$a->id.'/managers')->assertOk()->assertJsonCount(0, 'managers');
        $a->delete();
        $this->postJson('/owner/malls/'.$a->id.'/managers', $this->fields())->assertNotFound();
    }

    public function test_admin_login_is_real_and_the_static_html_demo_cannot_bypass_it(): void
    {
        $this->assertFileDoesNotExist(public_path('admin/index.html'));
        $this->get('/admin/index.html')->assertOk()->assertSee('id="adminLoginTemplate"', false)->assertSee('panda-login.css', false)->assertSee('panda-login.js', false);
        $this->get('/admin/dashboard')->assertRedirect('/admin/index.html');
        $this->withSession(['nexora.phase6.admin-session' => 'demo'])->getJson('/admin/dashboard')->assertUnauthorized();
        $this->postJson('/auth/admin/login', ['email' => 'admin@nexora.demo', 'password' => 'demo'])->assertUnprocessable();
        $this->get('/admin/two-factor-challenge.html')->assertRedirect('/admin/index.html');
    }

    public function test_manager_can_login_without_enrollment_then_enable_two_factor_from_settings(): void
    {
        $manager = $this->manager($this->mall());
        $this->login($manager)->assertOk()->assertJsonPath('redirect_url', '/admin/dashboard')->assertJsonPath('two_factor_setup_required', false);
        $this->get('/admin/dashboard')->assertOk();
        $this->get('/admin/index.html')->assertRedirect('/admin/dashboard');
        $this->getJson('/admin/dashboard/stores')->assertOk();
        $this->get('/admin/security.html')->assertOk()->assertSee('id="adminSecurity"', false);
        $this->postJson('/auth/admin/two-factor', ['password' => $this->password])->assertOk()->assertJsonStructure(['qr_code']);
        $code = app(Google2FA::class)->getCurrentOtp(Crypt::decrypt($manager->fresh()->two_factor_secret));
        $this->postJson('/auth/admin/two-factor/confirm', ['code' => $code])->assertOk()->assertJsonCount(8, 'recovery_codes');
        $this->get('/admin/dashboard')->assertOk()->assertViewHas('mall', fn ($mall) => $mall->id === $manager->mall_id);
        $this->get('/admin/index.html')->assertRedirect('/admin/dashboard');
        $this->deleteJson('/auth/admin/two-factor', ['password' => $this->password])->assertOk();
        $this->assertFalse($manager->fresh()->hasEnabledTwoFactorAuthentication());
        $this->get('/admin/dashboard')->assertOk();
        $this->postJson('/auth/logout')->assertOk();
        $this->login($manager)->assertOk()->assertJsonPath('redirect_url', '/admin/dashboard')->assertJsonPath('two_factor_enabled', false);
    }

    public function test_owner_account_is_directed_to_owner_portal_instead_of_an_unlinked_manager_page(): void
    {
        $owner = $this->owner();
        $owner->forceFill(['super_admin' => true])->save();
        $this->get('/admin/index.html')->assertRedirect('/owner/index.html');
        $this->get('/admin/dashboard')->assertRedirect('/owner/index.html');
        $this->get('/admin/security.html')->assertRedirect('/owner/index.html');
        $this->postJson('/auth/logout');
        $this->postJson('/auth/admin/login', ['email' => $owner->email, 'password' => $this->password])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest('admin');
        $this->assertFalse(session()->has('nexora.login'));
    }

    public function test_optional_manager_policy_cannot_bypass_owner_enrollment_or_disable_owner_two_factor(): void
    {
        $owner = $this->owner(enabled: false);
        $owner->forceFill(['super_admin' => true])->save();
        $this->getJson('/admin/dashboard/malls')->assertStatus(423);
        $this->enable($owner);
        $this->withSession(['nexora.two_factor.admin' => (string) $owner->id]);
        $this->deleteJson('/auth/admin/two-factor', ['password' => $this->password])->assertForbidden();
        $this->deleteJson('/auth/owner/two-factor', ['password' => $this->password])->assertForbidden();
        $this->assertTrue($owner->fresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_old_owner_challenge_in_manager_portal_does_not_consume_an_owner_recovery_code(): void
    {
        $owner = $this->owner();
        $owner->forceFill(['super_admin' => true])->save();
        $code = $owner->recoveryCodes()[0];
        $this->postJson('/auth/logout');
        $this->withSession(['nexora.login' => ['id' => $owner->id, 'guard' => 'admin', 'portal' => 'admin', 'remember' => false, 'expires_at' => now()->addMinutes(5)->timestamp, 'account_version' => 0]])
            ->postJson('/auth/admin/two-factor-challenge', ['recovery_code' => $code])->assertUnprocessable();
        $this->assertContains($code, $owner->fresh()->recoveryCodes());
        $this->get('/admin/two-factor-challenge.html')->assertRedirect('/owner/index.html');
        $this->assertFalse(session()->has('nexora.login'));
    }

    public function test_enabled_manager_challenges_are_portal_bound_and_recovery_codes_cannot_be_replayed(): void
    {
        $manager = $this->manager($this->mall(), true);
        $recovery = $manager->recoveryCodes()[0];
        $this->login($manager)->assertOk()->assertJsonPath('two_factor_required', true);
        $this->assertGuest('admin');
        $this->get('/admin/two-factor-challenge.html')->assertOk()->assertSee('id="adminRecoveryCode"', false);
        $this->postJson('/auth/owner/two-factor-challenge', ['recovery_code' => $recovery])->assertUnprocessable();
        $this->postJson('/auth/admin/two-factor-challenge', ['recovery_code' => $recovery])->assertOk()->assertJsonPath('redirect_url', '/admin/dashboard');
        $this->get('/admin/dashboard')->assertOk();
        $this->postJson('/auth/logout')->assertOk();
        $this->login($manager);
        $this->postJson('/auth/admin/two-factor-challenge', ['recovery_code' => $recovery])->assertUnprocessable();
    }

    public function test_manager_dashboard_and_existing_backend_reads_are_scoped_to_their_mall(): void
    {
        $a = $this->mall();
        $b = $this->mall('mall-b');
        $own = Store::create(['mall_id' => $a->id, 'name' => 'متجر مسموح', 'slug' => 'own', 'status' => 'active']);
        $other = Store::create(['mall_id' => $b->id, 'name' => 'متجر ممنوع', 'slug' => 'other', 'status' => 'active']);
        $manager = $this->manager($a, true);
        $this->actingAs($manager, 'admin')->withSession(['nexora.admin.version' => 1, 'nexora.two_factor.admin' => (string) $manager->id]);
        $this->get('/admin/dashboard')->assertOk()->assertViewHas('adminData', function ($data) use ($own) {
            return count($data['stores']) === 1 && $data['stores'][0]['recordId'] === $own->id && $data['orders'] === [] && $data['goods'] === [];
        });
        $this->getJson('/admin/dashboard/stores')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/admin/dashboard/stores/'.$other->id)->assertNotFound();
        $this->getJson('/owner/malls/'.$a->id.'/managers')->assertForbidden();
        $this->getJson('/owner/dashboard')->assertForbidden();
    }

    public function test_account_changes_revoke_active_manager_sessions_and_pending_password_challenges(): void
    {
        $mall = $this->mall();
        $manager = $this->manager($mall, true);
        $this->actingAs($manager, 'admin')->withSession(['nexora.admin.version' => 1, 'nexora.two_factor.admin' => (string) $manager->id]);
        $manager->forceFill(['version' => 2])->save();
        $this->getJson('/admin/dashboard/stores')->assertUnauthorized();
        $this->assertGuest('admin');
        $this->login($manager)->assertOk()->assertJsonPath('two_factor_required', true);
        $recovery = $manager->recoveryCodes()[0];
        $manager->forceFill(['version' => 3])->save();
        $this->postJson('/auth/admin/two-factor-challenge', ['recovery_code' => $recovery])->assertUnprocessable();
        $this->assertContains($recovery, $manager->fresh()->recoveryCodes());
    }

    public function test_paused_deleted_or_unavailable_mall_and_inactive_manager_block_login(): void
    {
        $mall = $this->mall();
        $manager = $this->manager($mall);
        $mall->update(['status' => 'inactive']);
        $this->login($manager)->assertUnprocessable();
        $mall->update(['status' => 'active']);
        $mall->delete();
        $this->login($manager)->assertUnprocessable();
        $mall->restore();
        $manager->update(['status' => 'inactive']);
        $this->login($manager)->assertUnprocessable();
    }

    public function test_recovery_management_requires_verified_session_and_password_and_logs_out_cleanly(): void
    {
        $manager = $this->manager($this->mall(), true);
        $this->actingAs($manager, 'admin')->withSession(['nexora.admin.version' => 1]);
        $this->get('/admin/security.html')->assertRedirect('/admin/index.html');
        $this->assertGuest('admin');
        $this->actingAs($manager, 'admin')->withSession(['nexora.admin.version' => 1, 'nexora.two_factor.admin' => (string) $manager->id]);
        $old = $manager->recoveryCodes();
        $this->postJson('/auth/admin/two-factor/recovery-codes', ['password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/auth/admin/two-factor/recovery-codes', ['password' => $this->password])->assertOk()->assertJsonCount(8, 'recovery_codes');
        $this->assertSame([], array_intersect($old, $manager->fresh()->recoveryCodes()));
        $this->postJson('/auth/logout')->assertOk();
        $this->get('/admin/dashboard')->assertRedirect('/admin/index.html');
    }

    public function test_manager_account_mutations_require_csrf_in_the_live_environment(): void
    {
        $mall = $this->mall();
        $manager = $this->manager($mall);
        $this->owner();
        $this->app['env'] = 'local';
        $this->postJson('/owner/malls/'.$mall->id.'/managers', $this->fields())->assertStatus(419);
        $this->putJson('/owner/malls/'.$mall->id.'/managers/'.$manager->id, ['name' => 'Changed', 'email' => 'changed@example.test', 'status' => 'active', 'version' => 1])->assertStatus(419);
        $this->assertSame(1, $manager->fresh()->version);
    }
}
