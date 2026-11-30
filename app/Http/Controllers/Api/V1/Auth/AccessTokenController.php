<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\VerifyTwoFactorCode;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Issues and revokes API access tokens for admin dashboard staff.
 */
class AccessTokenController extends ApiController
{
    /**
     * Log in: exchange email + password for a Bearer token.
     */
    public function store(LoginRequest $request, VerifyTwoFactorCode $verifyTwoFactor): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if ($user === null || ! Hash::check($request->validated('password'), $user->password)) {
            Log::channel('security')->notice('Failed login attempt.', [
                'user_id' => $user?->id,
                'ip' => $request->ip(),
            ]);
            ActivityLogger::log('auth.failed', 'Failed API sign-in attempt for '.$request->validated('email').'.', null, ['email' => $request->validated('email'), 'via' => 'api_token'], $user);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $user->is_active) {
            Log::channel('security')->warning('Login blocked for deactivated account.', [
                'user_id' => $user->id,
                'ip' => $request->ip(),
            ]);

            abort(403, 'Your account has been deactivated. Please contact an administrator.');
        }

        // Same MFA rules as the admin panel: no token without the second factor,
        // and accounts that must set up 2FA do so in the admin panel first.
        if ($user->hasTwoFactorEnabled()) {
            if (! $request->filled('code') && ! $request->filled('recovery_code')) {
                return response()->json([
                    'message' => 'Enter the code from your authenticator app.',
                    'two_factor' => true,
                    'errors' => ['code' => ['Enter the code from your authenticator app.']],
                ], 422);
            }

            if (! $verifyTwoFactor($user, $request->validated('code'), $request->validated('recovery_code'))) {
                throw ValidationException::withMessages(['code' => 'The two-factor code is not valid.']);
            }
        } elseif ($user->mustEnableTwoFactor()) {
            abort(403, 'Your role requires two-factor authentication. Set it up in the admin panel before using the API.');
        }

        if (Hash::needsRehash($user->password)) {
            $user->password = $request->validated('password');
        }

        $user->last_login_at = now();
        $user->save();

        $expiresAt = config('sanctum.expiration') ? now()->addMinutes((int) config('sanctum.expiration')) : null;
        $deviceName = $request->validated('device_name') ?: Str::limit((string) $request->userAgent(), 100, '') ?: 'api';
        $token = $user->createToken($deviceName, ['*'], $expiresAt);

        ActivityLogger::log('auth.login', "{$user->email} signed in to the API ({$deviceName}).", $user, ['via' => 'api_token'], $user);

        Log::channel('security')->info('User logged in.', [
            'user_id' => $user->id,
            'token_id' => $token->accessToken->id,
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'data' => [
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $expiresAt?->toIso8601String(),
                'user' => UserResource::make($user),
            ],
        ]);
    }

    /**
     * Log out of the current device: revoke the token used for this request.
     */
    public function destroy(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        Log::channel('security')->info('User logged out.', ['user_id' => $request->user()->id]);

        return response()->json(['message' => 'You have been logged out.']);
    }

    /**
     * Log out everywhere: revoke every token the user holds.
     */
    public function destroyAll(Request $request): JsonResponse
    {
        $revoked = $request->user()->tokens()->delete();

        Log::channel('security')->info('User logged out of all devices.', [
            'user_id' => $request->user()->id,
            'tokens_revoked' => $revoked,
        ]);

        return response()->json(['message' => 'You have been logged out of all devices.']);
    }
}
