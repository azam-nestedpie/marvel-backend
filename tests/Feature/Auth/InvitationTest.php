<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\AccountInvitation;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Invitation-only account creation, including the first Super Admin.
 */
class InvitationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function confirmed(User $user): static
    {
        return $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
    }

    public function test_install_command_invites_the_first_super_admin_and_prints_the_link(): void
    {
        Notification::fake();

        $this->artisan('marvel:install', ['email' => 'Founder@Example.com'])
            ->expectsOutputToContain('/admin/invitation/')
            ->assertSuccessful();

        $invitation = Invitation::sole();
        $this->assertSame('founder@example.com', $invitation->email);
        $this->assertSame([Role::SuperAdmin->value], $invitation->roles);
        Notification::assertSentTo(new AnonymousNotifiable, AccountInvitation::class, fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'founder@example.com');
    }

    public function test_install_command_refuses_when_a_super_admin_exists(): void
    {
        User::factory()->superAdmin()->create();

        $this->artisan('marvel:install', ['email' => 'second@example.com'])->assertFailed();

        $this->assertDatabaseEmpty('invitations');
    }

    public function test_install_command_rejects_an_invalid_email(): void
    {
        $this->artisan('marvel:install', ['email' => 'not-an-email'])->assertFailed();
    }

    public function test_install_still_prints_the_link_when_email_delivery_fails(): void
    {
        config(['mail.default' => 'failing', 'mail.mailers.failing' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 1]]);

        $this->artisan('marvel:install', ['email' => 'founder@example.com'])
            ->expectsOutputToContain('could not be sent')
            ->expectsOutputToContain('/admin/invitation/')
            ->assertSuccessful();
    }

    public function test_invitation_link_shows_who_is_invited_and_as_what(): void
    {
        $inviter = User::factory()->admin()->create(['name' => 'Ada Admin']);
        Invitation::factory()->withToken('valid-token')->create(['email' => 'new@example.com', 'roles' => ['finance-manager'], 'invited_by' => $inviter->id]);

        $this->getJson(route('admin.api.invitations.show', 'valid-token'))
            ->assertOk()
            ->assertJsonPath('data.email', 'new@example.com')
            ->assertJsonPath('data.role_label', 'Finance Manager')
            ->assertJsonPath('data.invited_by', 'Ada Admin');
    }

    public function test_accepting_creates_a_verified_account_with_the_roles_and_signs_in(): void
    {
        Invitation::factory()->withToken('valid-token')->create(['email' => 'new@example.com', 'roles' => [Role::SuperAdmin->value]]);

        $this->postJson(route('admin.api.invitations.accept', 'valid-token'), [
            'name' => 'Founding Admin',
            'password' => 'Str0ng-Passphrase',
            'password_confirmation' => 'Str0ng-Passphrase',
        ])->assertCreated()->assertJsonPath('data.is_super_admin', true)->assertJsonPath('data.must_enable_two_factor', true);

        $user = User::where('email', 'new@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertTrue($user->isSuperAdmin());
        $this->assertNotNull(Invitation::sole()->accepted_at);
    }

    public function test_an_invitation_works_only_once(): void
    {
        Invitation::factory()->withToken('valid-token')->create();
        $payload = ['name' => 'X', 'password' => 'Str0ng-Passphrase', 'password_confirmation' => 'Str0ng-Passphrase'];

        $this->postJson(route('admin.api.invitations.accept', 'valid-token'), $payload)->assertCreated();
        auth()->logout();

        $this->postJson(route('admin.api.invitations.accept', 'valid-token'), $payload)->assertNotFound();
        $this->assertSame(1, User::count());
    }

    public function test_expired_and_revoked_invitations_return_404(): void
    {
        Invitation::factory()->withToken('expired-token')->expired()->create();
        Invitation::factory()->withToken('revoked-token')->revoked()->create();

        $this->getJson(route('admin.api.invitations.show', 'expired-token'))->assertNotFound();
        $this->getJson(route('admin.api.invitations.show', 'revoked-token'))->assertNotFound();
    }

    public function test_accepting_while_signed_in_to_another_account_returns_409(): void
    {
        Invitation::factory()->withToken('valid-token')->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('admin.api.invitations.accept', 'valid-token'), ['name' => 'X', 'password' => 'Str0ng-Passphrase', 'password_confirmation' => 'Str0ng-Passphrase'])
            ->assertStatus(409);
    }

    public function test_accepting_requires_a_strong_confirmed_password(): void
    {
        Invitation::factory()->withToken('valid-token')->create();

        $this->postJson(route('admin.api.invitations.accept', 'valid-token'), ['name' => 'X', 'password' => 'weak', 'password_confirmation' => 'weak'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_admin_invites_staff_and_the_email_contains_a_one_time_link(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();

        $this->confirmed($admin)->postJson(route('admin.api.invitations.store'), ['email' => 'editor@example.com', 'roles' => ['editor']])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        Notification::assertSentTo(new AnonymousNotifiable, AccountInvitation::class, function (AccountInvitation $notification) {
            preg_match('~/admin/invitation/([A-Za-z0-9]{64})$~', $notification->url, $match);

            return isset($match[1]) && Invitation::findPendingByToken($match[1]) !== null;
        });
        $this->assertDatabaseMissing('invitations', ['token_hash' => null]);
    }

    public function test_inviting_requires_a_recent_password_confirmation(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson(route('admin.api.invitations.store'), ['email' => 'editor@example.com', 'roles' => ['editor']])
            ->assertStatus(423);
    }

    public function test_admin_cannot_invite_a_super_admin(): void
    {
        $this->confirmed(User::factory()->admin()->create())
            ->postJson(route('admin.api.invitations.store'), ['email' => 'boss@example.com', 'roles' => ['super-admin']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['roles' => 'You can only grant roles whose permissions you hold yourself.']);
    }

    public function test_cannot_invite_an_existing_account(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->confirmed(User::factory()->admin()->create())
            ->postJson(route('admin.api.invitations.store'), ['email' => 'taken@example.com', 'roles' => ['editor']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_resending_invalidates_the_previous_link(): void
    {
        Notification::fake();
        $invitation = Invitation::factory()->withToken('old-token')->create(['roles' => ['editor']]);

        $this->actingAs(User::factory()->admin()->create())->postJson(route('admin.api.invitations.resend', $invitation))->assertCreated();
        auth()->logout();

        $this->getJson(route('admin.api.invitations.show', 'old-token'))->assertNotFound();
        $this->assertSame(1, Invitation::query()->pending()->count());
    }

    public function test_revoking_stops_the_link_working(): void
    {
        $invitation = Invitation::factory()->withToken('valid-token')->create();

        $this->actingAs(User::factory()->admin()->create())->deleteJson(route('admin.api.invitations.destroy', $invitation))->assertNoContent();
        auth()->logout();

        $this->getJson(route('admin.api.invitations.show', 'valid-token'))->assertNotFound();
    }
}
