<?php

namespace Tests\Feature\Http\Controllers\Api\V1\Auth;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class NewPasswordControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const NEW = 'Brand-New-Pass-77';

    public function test_valid_token_resets_the_password_and_logs_out_every_device(): void
    {
        $user = User::factory()->create(['email' => 'staff@example.com']);
        $user->createToken('stolen-laptop');
        $token = Password::createToken($user);
        Event::fake([PasswordReset::class]);

        $this->postJson(route('api.v1.auth.password.reset'), [
            'token' => $token,
            'email' => 'staff@example.com',
            'password' => self::NEW,
            'password_confirmation' => self::NEW,
        ])->assertOk()->assertJsonPath('message', 'Your password has been reset.');

        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        Event::assertDispatched(PasswordReset::class, fn (PasswordReset $event): bool => $event->user->is($user));
    }

    public function test_reset_token_cannot_be_used_twice(): void
    {
        $user = User::factory()->create(['email' => 'staff@example.com']);
        $payload = [
            'token' => Password::createToken($user),
            'email' => 'staff@example.com',
            'password' => self::NEW,
            'password_confirmation' => self::NEW,
        ];

        $this->postJson(route('api.v1.auth.password.reset'), $payload)->assertOk();

        $this->postJson(route('api.v1.auth.password.reset'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'This password reset token is invalid.']);
    }

    public function test_returns_422_for_an_invalid_token(): void
    {
        $user = User::factory()->create(['email' => 'staff@example.com']);

        $this->postJson(route('api.v1.auth.password.reset'), [
            'token' => 'invalid-token',
            'email' => 'staff@example.com',
            'password' => self::NEW,
            'password_confirmation' => self::NEW,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'This password reset token is invalid.']);

        $this->assertFalse(Hash::check(self::NEW, $user->fresh()->password));
    }

    public function test_returns_422_for_a_weak_password(): void
    {
        $user = User::factory()->create(['email' => 'staff@example.com']);

        $this->postJson(route('api.v1.auth.password.reset'), [
            'token' => Password::createToken($user),
            'email' => 'staff@example.com',
            'password' => 'alllowercaseletters',
            'password_confirmation' => 'alllowercaseletters',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }
}
