<?php

namespace App\Actions\Auth;

use App\Models\User;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Fortify;

/**
 * Checks a TOTP code or a one-time recovery code for a user, outside Fortify's
 * session login flow (used by the token API so both entry points enforce MFA).
 * A used recovery code is replaced, exactly as Fortify does.
 */
class VerifyTwoFactorCode
{
    public function __construct(private TwoFactorAuthenticationProvider $provider) {}

    public function __invoke(User $user, ?string $code, ?string $recoveryCode): bool
    {
        if (! $user->hasTwoFactorEnabled()) {
            return true;
        }

        if (filled($code) && $this->provider->verify(Fortify::currentEncrypter()->decrypt($user->two_factor_secret), (string) $code)) {
            return true;
        }

        if (filled($recoveryCode)) {
            $match = collect($user->recoveryCodes())->first(fn (string $stored): bool => hash_equals($stored, (string) $recoveryCode));

            if ($match !== null) {
                $user->replaceRecoveryCode($match); // also dispatches RecoveryCodeReplaced

                return true;
            }
        }

        event(new TwoFactorAuthenticationFailed($user));

        return false;
    }
}
