<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Laravel\Fortify\Events\PasswordUpdatedViaController;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

/**
 * Writes every authentication-related event to the activity log, whichever
 * entry point raised it (admin panel session, API token, password reset...).
 */
class LogAuthenticationActivity
{
    public function handleLogin(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $event->user->forceFill(['last_login_at' => now()])->saveQuietly();

        ActivityLogger::log('auth.login', "{$event->user->email} signed in.", $event->user, ['remember' => $event->remember], $event->user);
    }

    public function handleFailed(Failed $event): void
    {
        $email = (string) ($event->credentials['email'] ?? '');

        ActivityLogger::log('auth.failed', "Failed sign-in attempt for {$email}.", null, ['email' => $email], $event->user instanceof User ? $event->user : null);
    }

    public function handleLockout(Lockout $event): void
    {
        $email = (string) $event->request->input('email');

        ActivityLogger::log('auth.lockout', "Sign-in temporarily locked for {$email} after repeated failures.", null, ['email' => $email]);
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            ActivityLogger::log('auth.logout', "{$event->user->email} signed out.", $event->user, user: $event->user);
        }
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        if ($event->user instanceof User) {
            ActivityLogger::log('auth.password_reset', "{$event->user->email} reset their password by email link.", $event->user, user: $event->user);
        }
    }

    public function handlePasswordUpdated(PasswordUpdatedViaController $event): void
    {
        ActivityLogger::log('auth.password_changed', "{$event->user->email} changed their password.", $event->user, user: $event->user);
    }

    public function handleVerified(Verified $event): void
    {
        if ($event->user instanceof User) {
            ActivityLogger::log('auth.email_verified', "{$event->user->email} verified their email address.", $event->user, user: $event->user);
        }
    }

    public function handleTwoFactorConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        ActivityLogger::log('auth.two_factor_enabled', "{$event->user->email} turned on two-factor authentication.", $event->user, user: $event->user);
    }

    public function handleTwoFactorDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        ActivityLogger::log('auth.two_factor_disabled', "{$event->user->email} turned off two-factor authentication.", $event->user, user: $event->user);
    }

    public function handleTwoFactorFailed(TwoFactorAuthenticationFailed $event): void
    {
        ActivityLogger::log('auth.two_factor_failed', "Invalid two-factor code entered for {$event->user->email}.", $event->user, user: $event->user);
    }

    public function handleRecoveryCodesGenerated(RecoveryCodesGenerated $event): void
    {
        ActivityLogger::log('auth.recovery_codes_regenerated', "{$event->user->email} generated new recovery codes.", $event->user, user: $event->user);
    }

    public function handleRecoveryCodeUsed(RecoveryCodeReplaced $event): void
    {
        ActivityLogger::log('auth.recovery_code_used', "{$event->user->email} signed in with a recovery code.", $event->user, user: $event->user);
    }
}
