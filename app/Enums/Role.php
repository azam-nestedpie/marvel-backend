<?php

namespace App\Enums;

/**
 * Built-in (system) roles. Each starts with a default permission set that
 * administrators may adjust from the admin panel; custom roles can be added too.
 *
 * Super Admin always has every permission (granted by a Gate::before check),
 * so it can never be locked out by a permission change.
 */
enum Role: string
{
    // Staff
    case SuperAdmin = 'super-admin';
    case Admin = 'admin';
    case DepartmentManager = 'department-manager';
    case FinanceManager = 'finance-manager';
    case Editor = 'editor';
    case ProjectAssociate = 'project-associate';

    // External accounts (future portals)
    case Client = 'client';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Administrator',
            self::DepartmentManager => 'Department Manager',
            self::FinanceManager => 'Finance Manager',
            self::Editor => 'Content Editor',
            self::ProjectAssociate => 'Project Associate',
            self::Client => 'Client',
            self::Student => 'Student',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Full, unrestricted access. Manages roles and permissions.',
            self::Admin => 'Runs the admin panel: staff, settings, content and the inbox.',
            self::DepartmentManager => 'Manages content and client requests for the business departments.',
            self::FinanceManager => 'Records quotes and payments and follows up on requests.',
            self::Editor => 'Writes and publishes website content, the blog and courses.',
            self::ProjectAssociate => 'Works on assigned client requests and contributes content.',
            self::Client => 'A client of Marvel Creative Tech Hub (client portal).',
            self::Student => 'A Digital Academy student (student portal).',
        };
    }

    /**
     * Permissions a role starts with when first created.
     *
     * @return list<Permission>
     */
    public function defaultPermissions(): array
    {
        $staffBase = [Permission::AccessAdmin, Permission::ViewDashboard];

        return match ($this) {
            self::SuperAdmin => Permission::cases(),
            self::Admin => array_values(array_filter(
                Permission::cases(),
                fn (Permission $permission): bool => ! in_array($permission, [
                    Permission::ManageRoles,
                    Permission::AccessClientPortal,
                    Permission::AccessStudentPortal,
                    Permission::AccessAssociatePortal,
                ], true),
            )),
            self::DepartmentManager => [...$staffBase, Permission::ManageContent, Permission::ManageAcademy, Permission::ViewInbox, Permission::ManageInbox],
            self::FinanceManager => [...$staffBase, Permission::ViewInbox, Permission::ManageInbox, Permission::ManageFinance],
            self::Editor => [...$staffBase, Permission::ManageContent, Permission::ManageBlog, Permission::ManageAcademy, Permission::ViewInbox, Permission::ManageInbox],
            self::ProjectAssociate => [...$staffBase, Permission::ManageBlog, Permission::ViewInbox, Permission::AccessAssociatePortal],
            self::Client => [Permission::AccessClientPortal],
            self::Student => [Permission::AccessStudentPortal],
        };
    }

    public function isStaff(): bool
    {
        return ! in_array($this, [self::Client, self::Student], true);
    }

    /**
     * Staff roles whose holders must use two-factor authentication
     * (when enforcement is on; see config('marvel.auth.enforce_two_factor')).
     *
     * @return list<string>
     */
    public static function requiringTwoFactor(): array
    {
        return [self::SuperAdmin->value, self::Admin->value, self::FinanceManager->value];
    }
}
