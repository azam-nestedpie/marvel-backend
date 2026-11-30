<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\Department;
use App\Models\Inquiry;
use App\Models\ProjectRequest;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The permission matrix as experienced through real endpoints, and the
 * rules that sit on top of it (2FA enforcement, email verification).
 */
class AuthorizationTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{Role, string, string, int}>
     */
    public static function accessMatrix(): array
    {
        return [
            'editor manages content' => [Role::Editor, 'GET', '/admin/api/departments', 200],
            'editor cannot manage staff' => [Role::Editor, 'GET', '/admin/api/users', 403],
            'editor cannot read activity' => [Role::Editor, 'GET', '/admin/api/activity', 403],
            'editor cannot edit settings' => [Role::Editor, 'GET', '/admin/api/settings', 403],
            'finance reads the inbox' => [Role::FinanceManager, 'GET', '/admin/api/project-requests', 200],
            'finance cannot manage content' => [Role::FinanceManager, 'GET', '/admin/api/departments', 403],
            'associate writes the blog' => [Role::ProjectAssociate, 'GET', '/admin/api/posts', 200],
            'associate cannot triage the inbox' => [Role::ProjectAssociate, 'PUT', '/admin/api/inquiries/1', 403],
            'department manager runs the academy' => [Role::DepartmentManager, 'GET', '/admin/api/courses', 200],
            'department manager cannot export subscribers' => [Role::DepartmentManager, 'GET', '/admin/api/newsletter-subscribers/export', 403],
            'admin reads activity' => [Role::Admin, 'GET', '/admin/api/activity', 200],
            'admin cannot edit roles' => [Role::Admin, 'PUT', '/admin/api/roles/1', 403],
            'client has no admin access' => [Role::Client, 'GET', '/admin/api/options', 403],
            'student has no admin access' => [Role::Student, 'GET', '/admin/api/options', 403],
            'super admin can do anything' => [Role::SuperAdmin, 'GET', '/admin/api/activity', 200],
        ];
    }

    #[DataProvider('accessMatrix')]
    public function test_role_access(Role $role, string $method, string $uri, int $status): void
    {
        Inquiry::factory()->create();
        $user = User::factory()->withRoles($role)->withTwoFactor()->create();

        $this->actingAs($user)->json($method, $uri)->assertStatus($status);
    }

    public function test_permissions_follow_role_changes_made_at_runtime(): void
    {
        $editor = User::factory()->create();
        $this->actingAs($editor)->getJson('/admin/api/activity')->assertForbidden();

        \Spatie\Permission\Models\Role::findByName(Role::Editor->value)->givePermissionTo('activity.view');

        $this->actingAs($editor->fresh())->getJson('/admin/api/activity')->assertOk();
    }

    public function test_roles_requiring_two_factor_are_blocked_until_it_is_set_up(): void
    {
        $admin = User::factory()->admin()->withoutTwoFactor()->create();

        $this->actingAs($admin)->getJson('/admin/api/dashboard')
            ->assertForbidden()
            ->assertJsonPath('code', 'two_factor_setup_required');

        // Their own account endpoints stay reachable so they can finish setup.
        $this->actingAs($admin)->getJson(route('admin.api.me'))->assertOk()->assertJsonPath('data.must_enable_two_factor', true);
    }

    public function test_two_factor_enforcement_can_be_switched_off(): void
    {
        config(['marvel.auth.enforce_two_factor' => false]);

        $this->actingAs(User::factory()->admin()->withoutTwoFactor()->create())->getJson('/admin/api/dashboard')->assertOk();
    }

    public function test_editors_are_not_forced_to_use_two_factor(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/admin/api/dashboard')->assertOk();
    }

    public function test_unverified_email_blocks_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->unverified()->create())->getJson('/admin/api/options')->assertForbidden();
    }

    public function test_only_finance_can_change_quotes_and_payments(): void
    {
        $request = ProjectRequest::factory()->create();
        $registration = StudentRegistration::factory()->create();

        $this->actingAs(User::factory()->create())->putJson("/admin/api/project-requests/{$request->id}", [
            'status' => 'quoted', 'priority' => 'normal', 'quoted_amount' => 999, 'currency' => 'USD',
        ])->assertOk();
        $this->actingAs(User::factory()->create())->putJson("/admin/api/student-registrations/{$registration->id}", [
            'status' => 'approved', 'payment_status' => 'paid', 'amount_paid' => 100,
        ])->assertOk();

        $this->assertNull($request->fresh()->quoted_amount);
        $this->assertSame('unpaid', $registration->fresh()->payment_status->value);

        $finance = User::factory()->withRoles(Role::FinanceManager)->withTwoFactor()->create();
        $this->actingAs($finance)->putJson("/admin/api/project-requests/{$request->id}", [
            'status' => 'quoted', 'priority' => 'normal', 'quoted_amount' => 999, 'currency' => 'usd',
        ])->assertOk();

        $this->assertSame('999.00', $request->fresh()->quoted_amount);
        $this->assertSame('USD', $request->fresh()->currency);
    }

    public function test_content_changes_are_written_to_the_activity_log(): void
    {
        $user = User::factory()->create();
        $department = Department::factory()->create();

        $this->actingAs($user)->putJson("/admin/api/departments/{$department->id}", ['name' => 'Renamed'])->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'event' => 'department.updated',
            'user_id' => $user->id,
            'subject_id' => $department->id,
        ]);
    }
}
