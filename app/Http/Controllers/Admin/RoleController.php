<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission as PermissionName;
use App\Enums\Role as RoleName;
use App\Http\Controllers\Controller;
use App\Support\ActivityLogger;
use App\Support\Authorization\AssignableRoles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

/**
 * Roles and their permissions. Listing is available to staff managers (to
 * choose roles when inviting); changes require the roles.manage permission.
 */
class RoleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $assignable = AssignableRoles::for($request->user())->pluck('name');

        $roles = Role::query()
            ->with('permissions:id,name')
            ->withCount('users')
            ->orderBy('id')
            ->get()
            ->map(fn (Role $role): array => [
                ...self::present($role),
                'assignable' => $assignable->contains($role->name),
            ]);

        $catalog = collect(PermissionName::cases())
            ->groupBy(fn (PermissionName $permission): string => $permission->group())
            ->map(fn ($permissions, string $group): array => [
                'group' => $group,
                'permissions' => $permissions->map(fn (PermissionName $permission): array => ['name' => $permission->value, 'label' => $permission->label()])->values(),
            ])
            ->values();

        return response()->json(['data' => $roles, 'meta' => ['permissions' => $catalog]]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'permissions' => ['array'],
            'permissions.*' => [Rule::enum(PermissionName::class)],
        ]);

        $this->ensureCanGrant($request, $validated['permissions'] ?? []);

        $name = Str::slug($validated['label']);
        abort_if($name === '' || Role::query()->where('name', $name)->exists(), 422, 'A role with this name already exists.');

        $role = Role::create(['name' => $name, 'guard_name' => 'web']);
        $role->syncPermissions($validated['permissions'] ?? []);

        ActivityLogger::log('role.created', "Created the {$name} role.", $role, ['permissions' => $validated['permissions'] ?? []]);

        return response()->json(['data' => self::present($role->load('permissions:id,name')->loadCount('users'))], 201);
    }

    /**
     * Replace a role's permissions. The Super Admin role cannot be edited: it
     * always holds every permission.
     */
    public function update(Request $request, Role $role): JsonResponse
    {
        abort_if($role->name === RoleName::SuperAdmin->value, 422, 'The Super Admin role always has every permission and cannot be edited.');

        $validated = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => [Rule::enum(PermissionName::class)],
        ]);

        $this->ensureCanGrant($request, $validated['permissions']);

        $before = $role->permissions->pluck('name');
        $role->syncPermissions($validated['permissions']);
        $after = collect($validated['permissions']);

        ActivityLogger::log('role.updated', "Changed the permissions of the {$role->name} role.", $role, [
            'granted' => $after->diff($before)->values()->all(),
            'revoked' => $before->diff($after)->values()->all(),
        ]);

        return response()->json(['data' => self::present($role->load('permissions:id,name')->loadCount('users'))]);
    }

    /**
     * Only custom roles that nobody holds can be deleted.
     */
    public function destroy(Role $role): Response
    {
        abort_if(RoleName::tryFrom($role->name) !== null, 422, 'Built-in roles cannot be deleted.');
        abort_if($role->users()->exists(), 422, 'Remove this role from every user before deleting it.');

        $role->delete();

        ActivityLogger::log('role.deleted', "Deleted the {$role->name} role.");

        return response()->noContent();
    }

    /**
     * Nobody but a Super Admin may grant a permission they do not hold themselves.
     *
     * @param  list<string>  $permissions
     */
    private function ensureCanGrant(Request $request, array $permissions): void
    {
        $missing = array_diff($permissions, $request->user()->permissionNames());

        if ($missing !== []) {
            throw ValidationException::withMessages(['permissions' => 'You cannot grant permissions you do not have: '.implode(', ', $missing).'.']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function present(Role $role): array
    {
        $system = RoleName::tryFrom($role->name);

        return [
            'id' => $role->id,
            'name' => $role->name,
            'label' => $system?->label() ?? Str::headline($role->name),
            'description' => $system?->description(),
            'is_system' => $system !== null,
            'is_staff' => $system?->isStaff() ?? true,
            'is_locked' => $system === RoleName::SuperAdmin,
            'permissions' => $system === RoleName::SuperAdmin ? PermissionName::values() : $role->permissions->pluck('name')->values(),
            'users_count' => $role->users_count ?? 0,
        ];
    }
}
