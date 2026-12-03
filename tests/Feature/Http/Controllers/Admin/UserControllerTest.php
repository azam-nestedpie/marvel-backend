<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin)->withSession(['auth.password_confirmed_at' => time()]);
    }

    public function test_index_lists_accounts_with_their_roles_and_filters_by_role(): void
    {
        User::factory()->withRoles(Role::FinanceManager)->create(['name' => 'Fiona Finance']);

        $this->getJson(route('admin.api.users.index', ['role' => 'finance-manager']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Fiona Finance')
            ->assertJsonPath('data.0.roles.0.name', 'finance-manager')
            ->assertJsonMissingPath('data.0.two_factor_secret');
    }

    public function test_admin_changes_roles_and_the_user_is_signed_out_everywhere(): void
    {
        $user = User::factory()->create();
        $user->createToken('phone');

        $this->putJson(route('admin.api.users.update', $user->id), ['name' => $user->name, 'roles' => ['finance-manager']])->assertOk();

        $this->assertSame(['finance-manager'], $user->fresh()->getRoleNames()->all());
        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseHas('activity_logs', ['event' => 'user.roles_changed', 'subject_id' => $user->id]);
    }

    public function test_updates_require_a_recent_password_confirmation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->withSession(['auth.password_confirmed_at' => time() - 4 * 3600])
            ->putJson(route('admin.api.users.update', $user->id), ['name' => 'X'])
            ->assertStatus(423);
    }

    public function test_deactivating_ends_the_users_sessions_and_tokens(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        $user->createToken('laptop');
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $this->withSession(['auth.password_confirmed_at' => time()]); // the driver change started a new session

        $this->putJson(route('admin.api.users.update', $user->id), ['name' => $user->name, 'is_active' => false])->assertOk();

        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_admin_cannot_grant_super_admin(): void
    {
        $user = User::factory()->create();

        $this->putJson(route('admin.api.users.update', $user->id), ['name' => $user->name, 'roles' => ['super-admin']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['roles']);
    }

    public function test_admin_cannot_manage_a_super_admin(): void
    {
        $boss = User::factory()->superAdmin()->create();

        $this->putJson(route('admin.api.users.update', $boss->id), ['name' => 'Demoted', 'roles' => ['editor']])->assertForbidden();
        $this->deleteJson(route('admin.api.users.destroy', $boss->id))->assertForbidden();

        $this->assertTrue($boss->fresh()->isSuperAdmin());
    }

    public function test_users_cannot_change_their_own_roles_or_deactivate_themselves(): void
    {
        $this->putJson(route('admin.api.users.update', $this->admin->id), ['name' => 'Me', 'roles' => ['editor']])->assertUnprocessable();
        $this->putJson(route('admin.api.users.update', $this->admin->id), ['name' => 'Me', 'is_active' => '0'])->assertUnprocessable();

        $this->putJson(route('admin.api.users.update', $this->admin->id), ['name' => 'Renamed Me'])->assertOk();
        $this->assertTrue($this->admin->fresh()->hasRole('admin'));
    }

    public function test_users_cannot_delete_themselves(): void
    {
        $this->deleteJson(route('admin.api.users.destroy', $this->admin->id))->assertUnprocessable();

        $this->assertModelExists($this->admin);
    }

    public function test_resetting_two_factor_forces_the_user_to_set_it_up_again(): void
    {
        $user = User::factory()->withRoles(Role::FinanceManager)->withTwoFactor()->create();

        $this->deleteJson(route('admin.api.users.two-factor.destroy', $user->id))->assertNoContent();

        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
        $this->assertTrue($user->fresh()->mustEnableTwoFactor());
    }

    public function test_admin_can_send_a_password_reset_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->postJson(route('admin.api.users.password-reset', $user->id))->assertOk();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_there_is_no_endpoint_to_create_accounts_with_a_password(): void
    {
        $this->postJson('/admin/api/users', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'Str0ngPassword'])->assertStatus(405);
    }
}
