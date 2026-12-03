<?php

namespace Tests\Feature\Http\Controllers\Api\V1\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const CURRENT = 'Current-Pass-42';

    private const NEW = 'Brand-New-Pass-77';

    public function test_password_is_changed_and_other_devices_are_logged_out(): void
    {
        $user = User::factory()->create(['password' => self::CURRENT]);
        $current = $user->createToken('laptop')->plainTextToken;
        $user->createToken('phone');

        $this->withToken($current)->putJson(route('api.v1.auth.password.update'), [
            'current_password' => self::CURRENT,
            'password' => self::NEW,
            'password_confirmation' => self::NEW,
        ])->assertOk()->assertJsonPath('message', 'Your password has been updated.');

        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));
        $this->assertSame(['laptop'], $user->tokens()->pluck('name')->all());
    }

    public function test_returns_422_when_current_password_is_wrong(): void
    {
        $user = User::factory()->create(['password' => self::CURRENT]);

        $this->withToken($user->createToken('laptop')->plainTextToken)->putJson(route('api.v1.auth.password.update'), [
            'current_password' => 'not-it',
            'password' => self::NEW,
            'password_confirmation' => self::NEW,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password' => 'Your current password is incorrect.']);

        $this->assertTrue(Hash::check(self::CURRENT, $user->fresh()->password));
    }

    public function test_returns_422_for_a_weak_password(): void
    {
        $user = User::factory()->create(['password' => self::CURRENT]);

        $this->withToken($user->createToken('laptop')->plainTextToken)->putJson(route('api.v1.auth.password.update'), [
            'current_password' => self::CURRENT,
            'password' => 'short',
            'password_confirmation' => 'short',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'The password field must be at least 10 characters.']);
    }

    public function test_returns_422_when_new_password_matches_the_current_one(): void
    {
        $user = User::factory()->create(['password' => self::CURRENT]);

        $this->withToken($user->createToken('laptop')->plainTextToken)->putJson(route('api.v1.auth.password.update'), [
            'current_password' => self::CURRENT,
            'password' => self::CURRENT,
            'password_confirmation' => self::CURRENT,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'Your new password must be different from your current password.']);
    }

    public function test_returns_422_when_confirmation_does_not_match(): void
    {
        $user = User::factory()->create(['password' => self::CURRENT]);

        $this->withToken($user->createToken('laptop')->plainTextToken)->putJson(route('api.v1.auth.password.update'), [
            'current_password' => self::CURRENT,
            'password' => self::NEW,
            'password_confirmation' => 'Something-Else-1',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'The password field confirmation does not match.']);
    }

    public function test_returns_401_without_a_token(): void
    {
        $this->putJson(route('api.v1.auth.password.update'), [])->assertUnauthorized();
    }
}
