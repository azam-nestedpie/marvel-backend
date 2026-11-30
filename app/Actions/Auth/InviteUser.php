<?php

namespace App\Actions\Auth;

use App\Enums\Role as RoleName;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\AccountInvitation;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates a one-time invitation and emails the link. Any earlier pending
 * invitation for the same address is revoked, so only the newest link works.
 */
class InviteUser
{
    /**
     * @param  list<string>  $roles
     * @return array{invitation: Invitation, url: string}
     */
    public function handle(string $email, array $roles, ?User $inviter = null, ?int $departmentId = null, bool $sendEmail = true): array
    {
        $email = Str::lower(trim($email));

        if (User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'An account with this email address already exists.']);
        }

        $token = Str::random(64);

        $invitation = DB::transaction(function () use ($email, $roles, $inviter, $departmentId, $token): Invitation {
            Invitation::query()->pending()->where('email', $email)->update(['revoked_at' => now()]);

            return Invitation::create([
                'email' => $email,
                'roles' => array_values($roles),
                'department_id' => $departmentId,
                'token_hash' => Invitation::hashToken($token),
                'invited_by' => $inviter?->id,
                'expires_at' => now()->addHours(config('marvel.auth.invitation_expiry_hours')),
            ]);
        });

        $url = self::acceptUrl($token);

        ActivityLogger::log('invitation.created', "Invited {$email} as ".self::roleLabel($roles).'.', $invitation, ['roles' => $roles], $inviter);

        if ($sendEmail) {
            $this->send($invitation, $url, $inviter);
        }

        return ['invitation' => $invitation, 'url' => $url];
    }

    /**
     * Email the invitation link (separate from creation so a caller can still
     * show the link when mail delivery fails).
     */
    public function send(Invitation $invitation, string $url, ?User $inviter = null): void
    {
        Notification::route('mail', $invitation->email)
            ->notify(new AccountInvitation($invitation, $url, self::roleLabel($invitation->roles), $inviter?->name));
    }

    /**
     * @param  list<string>  $roles
     */
    public static function roleLabel(array $roles): string
    {
        return collect($roles)->map(fn (string $role): string => RoleName::tryFrom($role)?->label() ?? Str::headline($role))->join(', ', ' and ');
    }

    public static function acceptUrl(string $token): string
    {
        return rtrim((string) config('app.url'), '/').'/admin/invitation/'.$token;
    }
}
