<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

/**
 * The same answer whether or not the email belongs to an account (and whether
 * or not a link was actually sent), so the endpoint cannot be used to find out
 * which staff accounts exist. Matches the token API's behaviour.
 */
class PasswordResetLinkResponse implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public const MESSAGE = 'If an account exists for that email, a password reset link has been sent.';

    public function __construct(public string $status = '') {}

    public function toResponse($request): JsonResponse
    {
        return response()->json(['message' => self::MESSAGE]);
    }
}
