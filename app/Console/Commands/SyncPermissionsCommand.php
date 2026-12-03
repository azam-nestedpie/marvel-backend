<?php

namespace App\Console\Commands;

use App\Actions\Auth\SyncPermissions;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('marvel:sync-permissions {--reset-roles : Restore every system role to its default permissions}')]
#[Description('Create/remove permissions and system roles to match the code (run on every deploy)')]
class SyncPermissionsCommand extends Command
{
    public function handle(SyncPermissions $sync): int
    {
        if ($this->option('reset-roles') && ! $this->confirm('This overwrites permission changes made to system roles in the admin panel. Continue?')) {
            return self::FAILURE;
        }

        $result = $sync->handle((bool) $this->option('reset-roles'));

        $this->components->info('Permissions are in sync.');
        $this->components->twoColumnDetail('Permissions created', (string) count($result['created_permissions']));
        $this->components->twoColumnDetail('Permissions removed', (string) count($result['removed_permissions']));
        $this->components->twoColumnDetail('Roles created', implode(', ', $result['created_roles']) ?: '0');

        return self::SUCCESS;
    }
}
