<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Actions\Auth\SyncPermissions;
use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Spatie\Permission\Models\Role as SpatieRole;
use Tests\TestCase;

class RoleControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        SyncPermissions::ensure();
    }

    private function asSuperAdmin(): static
    {
        return $this->actingAs(User::factory()->superAdmin()->create())->withSession(['auth.password_confirmed_at' => time()]);
    }

    public function test_index_lists_roles_with_permissions_and_the_permission_catalogue(): void
    {
        $this->asSuperAdmin()->getJson(route('admin.api.roles.index'))
            ->assertOk()
            ->assertJsonCount(count(Role::cases()), 'data')
            ->assertJsonPath('data.0.name', 'super-admin')
            ->assertJsonPath('data.0.is_locked', true)
            ->assertJsonPath('meta.permissions.0.group', 'Admin panel');
    }

    public function test_index_marks_which_roles_an_admin_may_assign(): void
    {
        $roles = collect($this->actingAs(User::factory()->admin()->create())->getJson(route('admin.api.roles.index'))->json('data'))->keyBy('name');

        $this->assertFalse($roles['super-admin']['assignable']);
        $this->assertTrue($roles['editor']['assignable']);
    }

    public function test_super_admin_edits_a_roles_permissions(): void
    {
        $role = SpatieRole::findByName('editor');

        $this->asSuperAdmin()->putJson(route('admin.api.roles.update', $role), ['permissions' => ['admin.access', 'blog.manage']])
            ->assertOk()
            ->assertJsonPath('data.permissions', ['admin.access', 'blog.manage']);

        $this->assertDatabaseHas('activity_logs', ['event' => 'role.updated']);
    }

    public function test_super_admin_role_cannot_be_edited(): void
    {
        $this->asSuperAdmin()->putJson(route('admin.api.roles.update', SpatieRole::findByName('super-admin')), ['permissions' => []])
            ->assertUnprocessable();
    }

    public function test_custom_role_can_be_created_and_deleted_when_unused(): void
    {
        $this->asSuperAdmin();

        $id = $this->postJson(route('admin.api.roles.store'), ['label' => 'Social Media Manager', 'permissions' => ['admin.access', 'blog.manage']])
            ->assertCreated()
            ->assertJsonPath('data.name', 'social-media-manager')
            ->json('data.id');

        $this->deleteJson(route('admin.api.roles.destroy', $id))->assertNoContent();
    }

    public function test_built_in_and_in_use_roles_cannot_be_deleted(): void
    {
        $this->asSuperAdmin()->deleteJson(route('admin.api.roles.destroy', SpatieRole::findByName('editor')))->assertUnprocessable();

        $custom = SpatieRole::create(['name' => 'interns', 'guard_name' => 'web']);
        User::factory()->withRoles('interns')->create();

        $this->deleteJson(route('admin.api.roles.destroy', $custom))->assertUnprocessable();
    }

    public function test_a_role_manager_cannot_grant_permissions_they_lack(): void
    {
        $manager = SpatieRole::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $manager->givePermissionTo([Permission::AccessAdmin->value, Permission::ManageRoles->value]);
        $user = User::factory()->withRoles('role-manager')->create();

        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
            ->putJson(route('admin.api.roles.update', $manager), ['permissions' => ['admin.access', 'roles.manage', 'settings.manage']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['permissions']);
    }
}
