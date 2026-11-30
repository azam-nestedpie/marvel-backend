<?php

namespace App\Enums;

/**
 * Every permission in the system. Permissions are the unit of authorization:
 * code checks permissions (never role names), and roles are just named bundles
 * of permissions that administrators can adjust.
 *
 * Add a case here, then run `php artisan marvel:sync-permissions`.
 */
enum Permission: string
{
    // Admin panel
    case AccessAdmin = 'admin.access';
    case ViewDashboard = 'dashboard.view';

    // Website content
    case ManageContent = 'content.manage';
    case ManageBlog = 'blog.manage';
    case ManageAcademy = 'academy.manage';

    // Inbox
    case ViewInbox = 'inbox.view';
    case ManageInbox = 'inbox.manage';
    case DeleteSubmissions = 'submissions.delete';

    // Finance
    case ManageFinance = 'finance.manage';

    // Administration
    case ManageSubscribers = 'subscribers.manage';
    case ManageSettings = 'settings.manage';
    case ManageUsers = 'users.manage';
    case ManageRoles = 'roles.manage';
    case ViewActivity = 'activity.view';

    // Future portals (client accounts, Digital Academy students, associates)
    case AccessClientPortal = 'portal.client';
    case AccessStudentPortal = 'portal.student';
    case AccessAssociatePortal = 'portal.associate';

    public function label(): string
    {
        return match ($this) {
            self::AccessAdmin => 'Sign in to the admin panel',
            self::ViewDashboard => 'View the dashboard',
            self::ManageContent => 'Manage website content',
            self::ManageBlog => 'Manage the blog',
            self::ManageAcademy => 'Manage Digital Academy courses and intakes',
            self::ViewInbox => 'Read inquiries, project requests and registrations',
            self::ManageInbox => 'Update submission status and notes',
            self::DeleteSubmissions => 'Delete submissions',
            self::ManageFinance => 'Record quotes and payments',
            self::ManageSubscribers => 'Manage and export newsletter subscribers',
            self::ManageSettings => 'Edit site settings',
            self::ManageUsers => 'Invite and manage staff accounts',
            self::ManageRoles => 'Edit roles and permissions',
            self::ViewActivity => 'View the activity log',
            self::AccessClientPortal => 'Use the client portal',
            self::AccessStudentPortal => 'Use the student portal',
            self::AccessAssociatePortal => 'Use the associate workspace',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::AccessAdmin, self::ViewDashboard => 'Admin panel',
            self::ManageContent, self::ManageBlog, self::ManageAcademy => 'Content',
            self::ViewInbox, self::ManageInbox, self::DeleteSubmissions => 'Inbox',
            self::ManageFinance => 'Finance',
            self::ManageSubscribers, self::ManageSettings, self::ManageUsers, self::ManageRoles, self::ViewActivity => 'Administration',
            self::AccessClientPortal, self::AccessStudentPortal, self::AccessAssociatePortal => 'Portals',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
