<?php

namespace Tests\Feature\Auth;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Session sign-in for the admin panel (Fortify under /admin/api).
 */
class AdminSessionAuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_valid_credentials_sign_in_records_last_login_and_activity(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create(['email' => 'staff@example.com']);

        $this->postJson(route('login.store'), ['email' => 'Staff@Example.com', 'password' => 'password'])
            ->assertOk()
            ->assertExactJson(['two_factor' => false]);

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->last_login_at->equalTo(now()));
        $this->assertDatabaseHas('activity_logs', ['event' => 'auth.login', 'user_id' => $user->id]);
    }

    public function test_wrong_password_returns_422_and_is_logged(): void
    {
        User::factory()->create(['email' => 'staff@example.com']);

        $this->postJson(route('login.store'), ['email' => 'staff@example.com', 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['event' => 'auth.failed']);
    }

    public function test_deactivated_account_gets_the_same_error_as_a_wrong_password(): void
    {
        User::factory()->inactive()->create(['email' => 'staff@example.com']);

        $this->postJson(route('login.store'), ['email' => 'staff@example.com', 'password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_repeated_failed_logins_return_429(): void
    {
        User::factory()->create(['email' => 'staff@example.com']);

        for ($i = 0; $i < config('marvel.auth.login_attempts_per_minute'); $i++) {
            $this->postJson(route('login.store'), ['email' => 'staff@example.com', 'password' => 'wrong']);
        }

        $this->postJson(route('login.store'), ['email' => 'staff@example.com', 'password' => 'password'])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_account_with_two_factor_must_pass_the_challenge(): void
    {
        $secret = app(TwoFactorAuthenticationProvider::class)->generateSecretKey();
        $user = User::factory()->withTwoFactor($secret)->create(['email' => 'staff@example.com']);

        $this->postJson(route('login.store'), ['email' => 'staff@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertExactJson(['two_factor' => true]);
        $this->assertGuest();

        $this->postJson(route('two-factor.login.store'), ['code' => '000000'])->assertUnprocessable();
        $this->assertGuest();

        $this->postJson(route('two-factor.login.store'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])->assertNoContent();
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_recovery_code_works_once(): void
    {
        $user = User::factory()->withTwoFactor()->create(['email' => 'staff@example.com']);
        $code = $user->recoveryCodes()[0];

        $this->postJson(route('login.store'), ['email' => 'staff@example.com', 'password' => 'password']);
        $this->postJson(route('two-factor.login.store'), ['recovery_code' => $code])->assertNoContent();

        $this->assertAuthenticatedAs($user);
        $this->assertNotContains($code, $user->fresh()->recoveryCodes());
        $this->assertDatabaseHas('activity_logs', ['event' => 'auth.recovery_code_used', 'user_id' => $user->id]);
    }

    public function test_logout_ends_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('logout'))->assertNoContent();

        $this->assertGuest('web');
        $this->assertDatabaseHas('activity_logs', ['event' => 'auth.logout', 'user_id' => $user->id]);
    }

    public function test_me_returns_roles_permissions_and_security_status(): void
    {
        $user = User::factory()->withRoles(Role::FinanceManager)->withoutTwoFactor()->create();

        $this->actingAs($user)->getJson(route('admin.api.me'))
            ->assertOk()
            ->assertJsonPath('data.roles', ['finance-manager'])
            ->assertJsonPath('data.role_label', 'Finance Manager')
            ->assertJsonPath('data.can_access_admin', true)
            ->assertJsonPath('data.two_factor_enabled', false)
            ->assertJsonPath('data.must_enable_two_factor', true)
            ->assertJsonFragment(['permissions' => array_map(fn (Permission $p): string => $p->value, Role::FinanceManager->defaultPermissions())]);
    }

    public function test_me_returns_401_for_guests(): void
    {
        $this->getJson(route('admin.api.me'))->assertUnauthorized();
    }

    public function test_staff_password_reset_link_points_to_the_admin_panel(): void
    {
        config(['app.url' => 'https://hub.example']);
        Notification::fake();
        $user = User::factory()->create(['email' => 'staff@example.com']);

        $this->postJson(route('password.email'), ['email' => 'staff@example.com'])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class, fn (ResetPassword $notification): bool => str_starts_with(
            $notification->toMail($user)->actionUrl,
            'https://hub.example/admin/reset-password?token='.$notification->token,
        ));
    }

    public function test_reset_link_request_gives_the_same_answer_for_unknown_emails(): void
    {
        User::factory()->create(['email' => 'staff@example.com']);

        $known = $this->postJson(route('password.email'), ['email' => 'staff@example.com'])->assertOk()->json();
        $unknown = $this->postJson(route('password.email'), ['email' => 'nobody@example.com'])->assertOk()->json();

        $this->assertSame($known, $unknown);
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create(['email' => 'staff@example.com']);
        $token = Password::createToken($user);

        $this->postJson(route('password.update'), [
            'token' => $token,
            'email' => 'staff@example.com',
            'password' => 'N3w-Secure-Passphrase',
            'password_confirmation' => 'N3w-Secure-Passphrase',
        ])->assertOk();

        $this->postJson(route('login.store'), ['email' => 'staff@example.com', 'password' => 'N3w-Secure-Passphrase'])->assertOk();
        $this->assertDatabaseHas('activity_logs', ['event' => 'auth.password_reset', 'user_id' => $user->id]);
    }

    public function test_reset_rejects_an_invalid_token(): void
    {
        User::factory()->create(['email' => 'staff@example.com']);

        $this->postJson(route('password.update'), [
            'token' => 'forged',
            'email' => 'staff@example.com',
            'password' => 'N3w-Secure-Passphrase',
            'password_confirmation' => 'N3w-Secure-Passphrase',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_self_registration_is_disabled(): void
    {
        $this->assertFalse(Route::has('register.store'));

        $this->postJson('/admin/api/register', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'Str0ng-Passphrase', 'password_confirmation' => 'Str0ng-Passphrase']);
        $this->assertDatabaseEmpty('users');
    }
}
