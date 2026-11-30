<?php

namespace App\Actions\Auth;

use App\Models\Invitation;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns a pending invitation into an account. The email address is treated as
 * verified, because the invitee proved they can read mail sent to it.
 */
class AcceptInvitation
{
    public function handle(Invitation $invitation, string $name, string $password): User
    {
        return DB::transaction(function () use ($invitation, $name, $password): User {
            // Lock the row so two simultaneous submissions cannot both succeed.
            $invitation = Invitation::query()->lockForUpdate()->findOrFail($invitation->id);

            if (! $invitation->isPending() || User::query()->where('email', $invitation->email)->exists()) {
                throw ValidationException::withMessages(['token' => 'This invitation is no longer valid.']);
            }

            SyncPermissions::ensure();

            $user = new User([
                'name' => $name,
                'email' => $invitation->email,
                'password' => $password,
                'department_id' => $invitation->department_id,
                'is_active' => true,
            ]);
            $user->email_verified_at = now();
            $user->save();
            $user->syncRoles($invitation->roles);

            $invitation->update(['accepted_at' => now(), 'user_id' => $user->id]);

            ActivityLogger::log('invitation.accepted', "{$user->email} accepted their invitation and created an account.", $user, ['roles' => $invitation->roles], $user);

            return $user;
        });
    }
}
