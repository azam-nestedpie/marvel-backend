<?php

namespace App\Console\Commands;

use App\Actions\Auth\InviteUser;
use App\Actions\Auth\SyncPermissions;
use App\Enums\Role;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * One-time setup of the first Super Admin. Nothing is hard-coded: the email is
 * given at run time, an invitation link is emailed (and printed, so setup also
 * works before email is configured), and the invitee chooses their own password.
 *
 * Refuses to run once a Super Admin exists. Further admins are invited from the
 * admin panel by that Super Admin.
 */
#[Signature('marvel:install {email? : Email address of the first Super Admin}')]
#[Description('Initialise the system: sync permissions and invite the first Super Admin')]
class InstallSuperAdminCommand extends Command
{
    public function handle(SyncPermissions $sync, InviteUser $invite): int
    {
        $sync->handle();
        $this->components->info('Roles and permissions are in place.');

        if (User::role(Role::SuperAdmin->value)->exists()) {
            $this->components->error('A Super Admin already exists. Invite further administrators from the admin panel.');

            return self::FAILURE;
        }

        $email = $this->argument('email') ?? $this->ask('Email address of the first Super Admin');

        $validator = Validator::make(['email' => $email], ['email' => ['required', 'email:rfc']]);
        if ($validator->fails()) {
            $this->components->error($validator->errors()->first('email'));

            return self::FAILURE;
        }

        try {
            ['invitation' => $invitation, 'url' => $url] = $invite->handle($email, [Role::SuperAdmin->value], sendEmail: false);
        } catch (ValidationException $exception) {
            $this->components->error(collect($exception->errors())->flatten()->first());

            return self::FAILURE;
        }

        try {
            $invite->send($invitation, $url);
            $this->components->info("Invitation emailed to {$email}.");
        } catch (Throwable $exception) {
            report($exception);
            $this->components->warn('The email could not be sent ('.$exception->getMessage().'). Use the link below instead.');
        }

        $this->newLine();
        $this->line('  One-time setup link (expires in '.config('marvel.auth.invitation_expiry_hours').' hours):');
        $this->line("  <fg=cyan>{$url}</>");
        $this->newLine();
        $this->components->warn('Treat this link like a password: anyone who opens it first becomes Super Admin.');

        ActivityLogger::log('system.installed', "Super Admin setup started for {$email} from the command line.");

        return self::SUCCESS;
    }
}
