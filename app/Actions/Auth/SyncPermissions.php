<?php

namespace App\Actions\Auth;

use App\Enums\Permission as PermissionName;
use App\Enums\Role as RoleName;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Makes the database match the permissions and system roles declared in code.
 *
 * - Every App\Enums\Permission case exists; obsolete permissions are removed.
 * - Every App\Enums\Role exists. A role gets its default permissions only when
 *   it is first created, so changes made in the admin panel are preserved
 *   (unless $resetSystemRoles is true).
 *
 * Idempotent: safe to run on every deploy.
 */
class SyncPermissions
{
    private const GUARD = 'web';

    /**
     * @return array{created_permissions: list<string>, removed_permissions: list<string>, created_roles: list<string>}
     */
    public function handle(bool $resetSystemRoles = false): array
    {
        $declared = PermissionName::values();
        $existing = Permission::query()->where('guard_name', self::GUARD)->pluck('name')->all();

        $created = array_values(array_diff($declared, $existing));
        foreach ($created as $name) {
            Permission::create(['name' => $name, 'guard_name' => self::GUARD]);
        }

        $removed = array_values(array_diff($existing, $declared));
        Permission::query()->where('guard_name', self::GUARD)->whereIn('name', $removed)->delete();

        // Model events may be muted (e.g. in seeders), so refresh the permission cache explicitly.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $createdRoles = [];
        foreach (RoleName::cases() as $roleName) {
            $role = Role::query()->firstOrCreate(['name' => $roleName->value, 'guard_name' => self::GUARD]);

            if ($role->wasRecentlyCreated || $resetSystemRoles || $role->permissions()->doesntExist()) {
                $role->syncPermissions(array_map(fn (PermissionName $permission): string => $permission->value, $roleName->defaultPermissions()));
            }

            if ($role->wasRecentlyCreated) {
                $createdRoles[] = $roleName->value;
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return ['created_permissions' => $created, 'removed_permissions' => $removed, 'created_roles' => $createdRoles];
    }

    /**
     * Cheap check used before assigning roles (e.g. in factories and seeders).
     */
    public static function ensure(): void
    {
        if (Role::query()->where('name', RoleName::SuperAdmin->value)->doesntExist()) {
            app(self::class)->handle();
        }
    }
}
