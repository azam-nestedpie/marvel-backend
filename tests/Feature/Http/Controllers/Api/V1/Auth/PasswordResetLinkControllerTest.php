<?php

namespace Tests\Feature\Http\Controllers\Api\V1\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetLinkControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const GENERIC_MESSAGE = 'If an account exists for that email, a password reset link has been sent.';

    /**
     * Client and student accounts reset on the website frontend; staff are sent
     * to the admin panel (see Tests\Feature\Auth\AdminSessionAuthenticationTest).
     */
    public function test_sends_a_reset_link_pointing_to_the_frontend(): void
    {
        config(['marvel.frontend_url' => 'https://marvel.test']);
        $user = User::factory()->withRoles(Role::Client)->create(['email' => 'staff@example.com']);
        Notification::fake();

        $this->postJson(route('api.v1.auth.password.email'), ['email' => 'Staff@Example.com'])
            ->assertOk()
            ->assertJsonPath('message', self::GENERIC_MESSAGE);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $url = $notification->toMail($user)->actionUrl;

            return str_starts_with($url, 'https://marvel.test/reset-password?token='.$notification->token)
                && str_contains($url, 'email=staff%40example.com');
        });
    }

    public function test_unknown_email_gets_the_same_response_and_no_email_is_sent(): void
    {
        Notification::fake();

        $this->postJson(route('api.v1.auth.password.email'), ['email' => 'nobody@example.com'])
            ->assertOk()
            ->assertJsonPath('message', self::GENERIC_MESSAGE);

        Notification::assertNothingSent();
    }

    public function test_returns_422_for_invalid_email(): void
    {
        $this->postJson(route('api.v1.auth.password.email'), ['email' => 'nope'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_returns_429_after_too_many_requests(): void
    {
        Notification::fake();
        $limit = config('marvel.auth.password_reset_attempts_per_minute');

        for ($i = 0; $i < $limit; $i++) {
            $this->postJson(route('api.v1.auth.password.email'), ['email' => 'nobody@example.com'])->assertOk();
        }

        $this->postJson(route('api.v1.auth.password.email'), ['email' => 'nobody@example.com'])->assertTooManyRequests();
    }
}
