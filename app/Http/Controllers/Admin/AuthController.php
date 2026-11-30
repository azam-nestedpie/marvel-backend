<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in user as the admin app needs it: profile, roles, effective
 * permissions and security status. Signing in and out is handled by Fortify.
 */
class AuthController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => self::profile($request->user())]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function profile(User $user): array
    {
        $user->loadMissing('roles:id,name', 'department:id,name');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar' => $user->avatar,
            'department' => $user->department?->only(['id', 'name']),
            'roles' => $user->roles->pluck('name')->values(),
            'role_label' => $user->primaryRole()?->label(),
            'permissions' => $user->permissionNames(),
            'is_super_admin' => $user->isSuperAdmin(),
            'can_access_admin' => $user->canAccessAdmin(),
            'email_verified' => $user->hasVerifiedEmail(),
            'two_factor_enabled' => $user->hasTwoFactorEnabled(),
            'two_factor_pending' => $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null,
            'must_enable_two_factor' => $user->mustEnableTwoFactor(),
            'last_login_at' => $user->last_login_at?->toIso8601String(),
        ];
    }
}
