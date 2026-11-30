<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * The token API enforces the same multi-factor rules as the admin panel.
 */
class TokenTwoFactorTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_token_login_asks_for_the_second_factor(): void
    {
        User::factory()->withTwoFactor()->create(['email' => 'staff@example.com']);

        $this->postJson(route('api.v1.auth.login'), ['email' => 'staff@example.com', 'password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonPath('two_factor', true);
    }

    public function test_token_is_issued_with_a_valid_code(): void
    {
        $secret = app(TwoFactorAuthenticationProvider::class)->generateSecretKey();
        User::factory()->withTwoFactor($secret)->create(['email' => 'staff@example.com']);

        $this->postJson(route('api.v1.auth.login'), [
            'email' => 'staff@example.com',
            'password' => 'password',
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertOk()->assertJsonStructure(['data' => ['token']]);
    }

    public function test_wrong_code_is_rejected_and_logged(): void
    {
        $user = User::factory()->withTwoFactor()->create(['email' => 'staff@example.com']);

        $this->postJson(route('api.v1.auth.login'), ['email' => 'staff@example.com', 'password' => 'password', 'code' => '000000'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);

        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseHas('activity_logs', ['event' => 'auth.two_factor_failed', 'user_id' => $user->id]);
    }

    public function test_recovery_code_is_accepted_once(): void
    {
        $user = User::factory()->withTwoFactor()->create(['email' => 'staff@example.com']);
        $code = $user->recoveryCodes()[0];
        $payload = ['email' => 'staff@example.com', 'password' => 'password', 'recovery_code' => $code];

        $this->postJson(route('api.v1.auth.login'), $payload)->assertOk();
        $this->postJson(route('api.v1.auth.login'), $payload)->assertUnprocessable();
    }

    public function test_privileged_account_without_two_factor_gets_no_token(): void
    {
        User::factory()->admin()->withoutTwoFactor()->create(['email' => 'boss@example.com']);

        $this->postJson(route('api.v1.auth.login'), ['email' => 'boss@example.com', 'password' => 'password'])->assertForbidden();
    }
}
