<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;
use Tests\TestCase;

class CustomerPasswordTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Notification::fake();
        $this->customer = User::create(['name' => 'محمود', 'email' => 'customer@example.test', 'password' => 'Old-private-123', 'status' => 'active']);
        $this->customer->roles()->sync([Role::where('name', 'customer')->value('id')]);
    }

    private function fields(string $token, array $changes = []): array
    {
        return array_replace(['email' => $this->customer->email, 'token' => $token, 'password' => 'New-private-123', 'password_confirmation' => 'New-private-123'], $changes);
    }

    public function test_link_request_is_generic_and_never_returns_the_secret(): void
    {
        $reply = $this->postJson('/auth/customer/forgot-password', ['email' => $this->customer->email])->assertOk()->json();
        Notification::assertSentTo($this->customer, ResetPassword::class, function ($notification) use ($reply) {
            $this->assertStringNotContainsString($notification->token, json_encode($reply));
            $this->assertDatabaseMissing('password_reset_tokens', ['token' => $notification->token]);
            config(['app.url' => 'http://127.0.0.1:8000']);
            $url = $notification->toMail($this->customer)->actionUrl;
            $this->assertStringStartsWith('http://127.0.0.1:8000/customer/reset-password.html?', $url);
            $this->assertStringContainsString($notification->token, $url);

            return true;
        });
        $this->postJson('/auth/customer/forgot-password', ['email' => 'missing@example.test'])->assertOk()->assertExactJson($reply);
    }

    public function test_inactive_deleted_vendor_and_hybrid_accounts_receive_no_customer_reset(): void
    {
        $this->customer->update(['status' => 'inactive']);
        $this->postJson('/auth/customer/forgot-password', ['email' => $this->customer->email])->assertOk();
        $this->customer->update(['status' => 'active']);
        $this->customer->roles()->attach(Role::where('name', 'vendor')->value('id'));
        $this->postJson('/auth/customer/forgot-password', ['email' => $this->customer->email])->assertOk();
        $this->customer->roles()->sync([Role::where('name', 'vendor')->value('id')]);
        $this->postJson('/auth/customer/forgot-password', ['email' => $this->customer->email])->assertOk();
        $this->customer->roles()->sync([Role::where('name', 'customer')->value('id')]);
        $this->customer->delete();
        $this->postJson('/auth/customer/forgot-password', ['email' => $this->customer->email])->assertOk();
        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_reset_is_single_use_revokes_old_sessions_and_preserves_two_factor(): void
    {
        app(EnableTwoFactorAuthentication::class)($this->customer);
        $this->customer->forceFill(['two_factor_confirmed_at' => now(), 'remember_token' => 'previous-remember-token'])->save();
        $secret = $this->customer->two_factor_secret;
        $recovery = $this->customer->two_factor_recovery_codes;
        $token = Password::broker('users')->createToken($this->customer);
        $this->actingAs($this->customer, 'web')->withSession(['nexora.customer.version' => 0, 'nexora.two_factor.web' => (string) $this->customer->id]);
        $this->postJson('/auth/customer/reset-password', $this->fields($token))->assertOk()->assertJsonPath('redirect_url', '/customer/auth.html');
        $fresh = $this->customer->fresh();
        $this->assertTrue(Hash::check('New-private-123', $fresh->password));
        $this->assertFalse(Hash::check('Old-private-123', $fresh->password));
        $this->assertSame(1, $fresh->version);
        $this->assertNotSame('previous-remember-token', $fresh->remember_token);
        $this->assertSame($secret, $fresh->two_factor_secret);
        $this->assertSame($recovery, $fresh->two_factor_recovery_codes);
        $this->postJson('/auth/customer/reset-password', $this->fields($token))->assertUnprocessable();
        $this->actingAs($fresh, 'web');
        $this->getJson('/auth/customer/session')->assertUnauthorized();
        $this->postJson('/auth/customer/login', ['email' => $this->customer->email, 'password' => 'New-private-123'])->assertOk()->assertJsonPath('two_factor_required', true);
    }

    public function test_expired_invalid_foreign_and_blocked_tokens_cannot_change_password(): void
    {
        $token = Password::broker('users')->createToken($this->customer);
        $this->postJson('/auth/customer/reset-password', $this->fields(str_repeat('0', 64)))->assertUnprocessable();
        $this->postJson('/auth/customer/reset-password', $this->fields($token, ['email' => 'missing@example.test']))->assertUnprocessable();
        $this->customer->update(['status' => 'inactive']);
        $this->postJson('/auth/customer/reset-password', $this->fields($token))->assertUnprocessable();
        $this->customer->update(['status' => 'active']);
        $this->travel(61)->minutes();
        $this->postJson('/auth/customer/reset-password', $this->fields($token))->assertUnprocessable();
        $this->assertTrue(Hash::check('Old-private-123', $this->customer->fresh()->password));
    }

    public function test_validation_does_not_consume_a_good_token_and_forms_keep_secrets_private(): void
    {
        $token = Password::broker('users')->createToken($this->customer);
        $this->postJson('/auth/customer/reset-password', $this->fields($token, ['password' => 'short']))->assertUnprocessable();
        $this->postJson('/auth/customer/reset-password', $this->fields($token, ['password_confirmation' => 'different']))->assertUnprocessable();
        $this->get('/customer/forgot-password.html')->assertOk()->assertSee('auth-template.css')->assertSee('passwordForm');
        $this->get('/customer/reset-password.html?'.http_build_query(['email' => $this->customer->email, 'token' => $token]))
            ->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Robots-Tag', 'noindex')->assertSee('new-password');
        $this->postJson('/auth/customer/reset-password', $this->fields($token))->assertOk();
    }

    public function test_failed_reset_event_rolls_back_password_version_and_token_consumption(): void
    {
        $token = Password::broker('users')->createToken($this->customer);
        Event::listen(PasswordReset::class, fn () => throw new \RuntimeException('QA rollback'));
        $this->postJson('/auth/customer/reset-password', $this->fields($token))->assertStatus(500);
        $fresh = $this->customer->fresh();
        $this->assertTrue(Hash::check('Old-private-123', $fresh->password));
        $this->assertSame(0, $fresh->version);
        $this->assertTrue(Password::broker('users')->tokenExists($fresh, $token));
    }
}
