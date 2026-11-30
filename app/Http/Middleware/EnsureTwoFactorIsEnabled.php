<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks accounts in privileged roles (see App\Enums\Role::requiringTwoFactor)
 * until they have confirmed two-factor authentication. The admin app reads the
 * "code" and sends the user to their security page to finish setup.
 */
class EnsureTwoFactorIsEnabled
{
    public const CODE = 'two_factor_setup_required';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->mustEnableTwoFactor()) {
            return response()->json([
                'message' => 'Your role requires two-factor authentication. Please set it up to continue.',
                'code' => self::CODE,
            ], 403);
        }

        return $next($request);
    }
}
