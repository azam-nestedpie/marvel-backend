<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Auth\UpdatePasswordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;

class PasswordController extends ApiController
{
    /**
     * Change the signed-in user's password. Every other device is logged out;
     * the device making the change stays signed in.
     */
    public function update(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->update(['password' => $request->validated('password')]);

        $currentToken = $user->currentAccessToken();

        $revoked = $user->tokens()
            ->when($currentToken instanceof PersonalAccessToken, fn ($query) => $query->whereKeyNot($currentToken->getKey()))
            ->delete();

        Log::channel('security')->info('User changed password.', [
            'user_id' => $user->id,
            'tokens_revoked' => $revoked,
        ]);

        return response()->json(['message' => 'Your password has been updated.']);
    }
}
