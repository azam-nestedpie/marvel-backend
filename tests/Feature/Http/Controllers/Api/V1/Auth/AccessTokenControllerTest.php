<?php

namespace Tests\Feature\Http\Controllers\Api\V1\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class AccessTokenControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const PASSWORD = 'Correct-Horse-42';

    private function staff(array $attributes = []): User
    {
        return User::factory()->create(['email' => 'staff@example.com', 'password' => self::PASSWORD, ...$attributes]);
    }

    public function test_valid_credentials_return_a_bearer_token_that_authenticates_requests(): void
    {
        $this->freezeSecond();
        $user = $this->staff();

        $response = $this->postJson(route('api.v1.auth.login'), [
            'email' => 'staff@example.com',
            'password' => self::PASSWORD,
            'device_name' => 'Admin dashboard',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'staff@example.com')
            ->assertJsonPath('data.expires_at', now()->addMinutes(config('sanctum.expiration'))->toIso8601String())
            ->assertJsonMissingPath('data.user.password');
        $this->assertTrue($user->fresh()->last_login_at->equalTo(now()));
        $this->assertSame('Admin dashboard', $user->tokens()->sole()->name);

        $this->withToken($response->json('data.token'))
            ->getJson(route('api.v1.auth.me'))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_email_is_matched_case_insensitively(): void
    {
        $this->staff();

        $this->postJson(route('api.v1.auth.login'), ['email' => ' STAFF@Example.com ', 'password' => self::PASSWORD])
            ->assertOk();
    }

    public function test_wrong_password_returns_422_with_a_generic_message(): void
    {
        $this->staff();

        $this->postJson(route('api.v1.auth.login'), ['email' => 'staff@example.com', 'password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'These credentials do not match our records.']);

        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    public function test_unknown_email_returns_the_same_generic_message(): void
    {
        $this->postJson(route('api.v1.auth.login'), ['email' => 'nobody@example.com', 'password' => self::PASSWORD])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'These credentials do not match our records.']);
    }

    public function test_deactivated_account_returns_403_and_receives_no_token(): void
    {
        $this->staff(['is_active' => false]);

        $this->postJson(route('api.v1.auth.login'), ['email' => 'staff@example.com', 'password' => self::PASSWORD])
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account has been deactivated. Please contact an administrator.');

        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    public function test_empty_payload_returns_422(): void
    {
        $this->postJson(route('api.v1.auth.login'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_returns_429_after_too_many_attempts_for_one_email(): void
    {
        $this->staff();
        $attempts = config('marvel.auth.login_attempts_per_minute');

        for ($i = 0; $i < $attempts; $i++) {
            $this->postJson(route('api.v1.auth.login'), ['email' => 'staff@example.com', 'password' => 'wrong'])->assertUnprocessable();
        }

        $this->postJson(route('api.v1.auth.login'), ['email' => 'staff@example.com', 'password' => self::PASSWORD])
            ->assertTooManyRequests();
    }

    public function test_failed_attempt_is_written_to_the_security_log_without_the_password(): void
    {
        $user = $this->staff();
        // The attempt is also recorded in the activity log (admin channel).
        Log::shouldReceive('channel')->with('admin')->andReturnSelf();
        Log::shouldReceive('info');
        Log::shouldReceive('channel')->once()->with('security')->andReturnSelf();
        Log::shouldReceive('notice')->once()->with('Failed login attempt.', Mockery::on(
            fn (array $context): bool => $context['user_id'] === $user->id && ! in_array('wrong-password', $context, true),
        ));

        $this->postJson(route('api.v1.auth.login'), ['email' => 'staff@example.com', 'password' => 'wrong-password']);
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $user = $this->staff();
        $current = $user->createToken('laptop')->plainTextToken;
        $other = $user->createToken('phone')->plainTextToken;

        $this->withToken($current)->postJson(route('api.v1.auth.logout'))
            ->assertOk()
            ->assertJsonPath('message', 'You have been logged out.');

        $this->assertSame(['phone'], $user->tokens()->pluck('name')->all());
        $this->app['auth']->forgetGuards();
        $this->withToken($current)->getJson(route('api.v1.auth.me'))->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($other)->getJson(route('api.v1.auth.me'))->assertOk();
    }

    public function test_logout_all_revokes_every_token(): void
    {
        $user = $this->staff();
        $current = $user->createToken('laptop')->plainTextToken;
        $user->createToken('phone');

        $this->withToken($current)->postJson(route('api.v1.auth.logout-all'))->assertOk();

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_logout_returns_401_without_a_token(): void
    {
        $this->postJson(route('api.v1.auth.logout'))->assertUnauthorized();
    }

    public function test_expired_token_returns_401(): void
    {
        $token = $this->staff()->createToken('laptop', ['*'], now()->addDay())->plainTextToken;

        $this->travel(2)->days();

        $this->withToken($token)->getJson(route('api.v1.auth.me'))->assertUnauthorized();
    }
}
