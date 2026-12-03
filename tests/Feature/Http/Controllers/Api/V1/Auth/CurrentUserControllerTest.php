<?php

namespace Tests\Feature\Http\Controllers\Api\V1\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CurrentUserControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_returns_the_signed_in_users_profile(): void
    {
        $user = User::factory()->admin()->create();

        $this->withToken($user->createToken('laptop')->plainTextToken)
            ->getJson(route('api.v1.auth.me'))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonPath('data.role_label', 'Administrator')
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
    }

    public function test_returns_401_without_a_token(): void
    {
        $this->getJson(route('api.v1.auth.me'))
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_returns_401_json_even_when_the_client_does_not_ask_for_json(): void
    {
        $this->get(route('api.v1.auth.me'))->assertUnauthorized();
    }

    public function test_returns_401_for_an_invalid_token(): void
    {
        $this->withToken('1|not-a-real-token')->getJson(route('api.v1.auth.me'))->assertUnauthorized();
    }

    public function test_deactivated_user_is_rejected_with_403_and_their_token_is_revoked(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('laptop')->plainTextToken;
        $user->update(['is_active' => false]);

        $this->withToken($token)->getJson(route('api.v1.auth.me'))
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account has been deactivated. Please contact an administrator.');

        $this->assertSame(0, $user->tokens()->count());
    }
}
