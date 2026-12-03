<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Mail\Transport\ResendTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Self-service security: two-factor setup, active sessions, activity log, mail transport.
 */
class AccountSecurityTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_two_factor_setup_requires_password_then_a_valid_code(): void
    {
        $user = User::factory()->admin()->withoutTwoFactor()->create();

        $this->actingAs($user)->postJson(route('two-factor.enable'))->assertStatus(423);

        $this->withSession(['auth.password_confirmed_at' => time()]);
        $this->postJson(route('two-factor.enable'))->assertOk();
        $this->getJson(route('two-factor.qr-code'))->assertOk()->assertJsonStructure(['svg', 'url']);

        $this->postJson(route('two-factor.confirm'), ['code' => '000000'])->assertUnprocessable();

        $secret = decrypt($user->fresh()->two_factor_secret);
        $this->postJson(route('two-factor.confirm'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])->assertOk();

        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
        $this->assertDatabaseHas('activity_logs', ['event' => 'auth.two_factor_enabled', 'user_id' => $user->id]);
        $this->getJson('/admin/api/dashboard')->assertOk();
    }

    public function test_sessions_are_listed_without_exposing_session_ids(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        DB::table('sessions')->insert([
            ['id' => 'secret-session-a', 'user_id' => $user->id, 'ip_address' => '10.0.0.1', 'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X) Chrome/130', 'payload' => '', 'last_activity' => time()],
            ['id' => 'other-users-session', 'user_id' => User::factory()->create()->id, 'ip_address' => null, 'user_agent' => null, 'payload' => '', 'last_activity' => time()],
        ]);

        $response = $this->actingAs($user)->getJson(route('admin.api.account.sessions.index'))->assertOk();

        $response->assertJsonCount(1, 'data')->assertJsonPath('data.0.device', 'Chrome on macOS');
        $this->assertStringNotContainsString('secret-session-a', $response->getContent());
    }

    public function test_signing_out_other_devices_requires_password_confirmation(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        DB::table('sessions')->insert(['id' => 'elsewhere', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($user)->deleteJson(route('admin.api.account.sessions.destroy-others'))->assertStatus(423);

        $this->withSession(['auth.password_confirmed_at' => time()])
            ->deleteJson(route('admin.api.account.sessions.destroy-others'))
            ->assertNoContent();

        $this->assertDatabaseMissing('sessions', ['id' => 'elsewhere']);
    }

    public function test_activity_log_is_filterable(): void
    {
        $admin = User::factory()->admin()->create();
        ActivityLog::create(['event' => 'auth.failed', 'description' => 'Failed sign-in attempt for x@example.com.', 'created_at' => now()]);
        ActivityLog::create(['event' => 'department.updated', 'description' => 'Updated Department #1.', 'user_id' => $admin->id, 'created_at' => now()]);

        $this->actingAs($admin)->getJson(route('admin.api.activity.index', ['event' => 'auth']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.event', 'auth.failed')
            ->assertJsonPath('data.0.category', 'auth');
    }

    public function test_old_activity_is_pruned(): void
    {
        config(['marvel.auth.activity_retention_days' => 30]);
        ActivityLog::create(['event' => 'auth.login', 'description' => 'old', 'created_at' => now()->subDays(31)]);
        ActivityLog::create(['event' => 'auth.login', 'description' => 'recent', 'created_at' => now()->subDays(29)]);

        $this->artisan('model:prune', ['--model' => [ActivityLog::class]])->assertSuccessful();

        $this->assertSame(['recent'], ActivityLog::pluck('description')->all());
    }

    public function test_resend_transport_is_wired_to_the_api_key(): void
    {
        config(['mail.default' => 'resend', 'services.resend.key' => 're_test_key']);

        $this->assertInstanceOf(ResendTransport::class, Mail::mailer('resend')->getSymfonyTransport());
    }

    public function test_verification_email_can_be_requested(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->postJson(route('verification.send'))->assertStatus(202);

        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
