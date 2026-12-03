<?php

namespace App\Support\Authorization;

use App\Enums\Role as RoleName;
use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

/**
 * Prevents privilege escalation: a user may only grant roles whose permissions
 * they already hold themselves. Only a Super Admin can grant Super Admin.
 */
class AssignableRoles
{
    /**
     * @return Collection<int, Role>
     */
    public static function for(User $actor): Collection
    {
        $roles = Role::query()->with('permissions:id,name')->orderBy('id')->get();

        if ($actor->isSuperAdmin()) {
            return $roles;
        }

        $held = collect($actor->permissionNames());

        return $roles
            ->reject(fn (Role $role): bool => $role->name === RoleName::SuperAdmin->value)
            ->filter(fn (Role $role): bool => $role->permissions->pluck('name')->diff($held)->isEmpty())
            ->values();
    }

    /**
     * @param  list<string>  $roleNames
     */
    public static function allows(User $actor, array $roleNames): bool
    {
        $assignable = self::for($actor)->pluck('name');

        return collect($roleNames)->diff($assignable)->isEmpty();
    }
}
