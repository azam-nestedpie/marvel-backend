<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Auth\AcceptInvitation;
use App\Actions\Auth\InviteUser;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/**
 * Public endpoints behind the invitation link: look up the invitation, then
 * create the account (choosing a password) and sign straight in.
 */
class InvitationAcceptanceController extends Controller
{
    public function show(string $token): JsonResponse
    {
        $invitation = Invitation::findPendingByToken($token);

        abort_if($invitation === null, 404, 'This invitation link is invalid or has expired. Ask an administrator to send a new one.');

        return response()->json(['data' => [
            'email' => $invitation->email,
            'role_label' => InviteUser::roleLabel($invitation->roles),
            'invited_by' => $invitation->inviter?->name,
            'expires_at' => $invitation->expires_at->toIso8601String(),
        ]]);
    }

    public function store(Request $request, string $token, AcceptInvitation $accept): JsonResponse
    {
        $invitation = Invitation::findPendingByToken($token);

        abort_if($invitation === null, 404, 'This invitation link is invalid or has expired. Ask an administrator to send a new one.');
        abort_if(Auth::guard('web')->check(), 409, 'You are signed in to another account. Sign out, then open the invitation link again.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user = $accept->handle($invitation, $validated['name'], $validated['password']);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return response()->json(['data' => AuthController::profile($user)], 201);
    }
}
