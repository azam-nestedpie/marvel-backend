<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Auth\InviteUser;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Support\ActivityLogger;
use App\Support\Authorization\AssignableRoles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Staff invitations: the only way new accounts are created.
 */
class InvitationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $invitations = Invitation::query()
            ->with('inviter:id,name', 'user:id,name')
            ->when($request->input('status') === 'pending', fn ($query) => $query->pending())
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => $invitations->getCollection()->map(fn (Invitation $invitation): array => self::present($invitation)),
            'meta' => ['total' => $invitations->total(), 'current_page' => $invitations->currentPage(), 'last_page' => $invitations->lastPage()],
        ]);
    }

    public function store(Request $request, InviteUser $invite): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
        ]);

        $this->authorizeRoles($request, $validated['roles']);

        ['invitation' => $invitation] = $invite->handle($validated['email'], $validated['roles'], $request->user(), $validated['department_id'] ?? null);

        return response()->json(['data' => self::present($invitation->load('inviter:id,name'))], 201);
    }

    /**
     * Issue a fresh link (the old one stops working) and email it again.
     */
    public function resend(Request $request, Invitation $invitation, InviteUser $invite): JsonResponse
    {
        abort_if($invitation->accepted_at !== null, 422, 'This invitation has already been accepted.');

        $this->authorizeRoles($request, $invitation->roles);

        ['invitation' => $fresh] = $invite->handle($invitation->email, $invitation->roles, $request->user(), $invitation->department_id);

        return response()->json(['data' => self::present($fresh->load('inviter:id,name'))], 201);
    }

    public function destroy(Request $request, Invitation $invitation): Response
    {
        abort_if($invitation->accepted_at !== null, 422, 'This invitation has already been accepted.');

        $invitation->update(['revoked_at' => now()]);

        ActivityLogger::log('invitation.revoked', "Revoked the invitation for {$invitation->email}.", $invitation);

        return response()->noContent();
    }

    /**
     * @param  list<string>  $roles
     */
    private function authorizeRoles(Request $request, array $roles): void
    {
        if (! AssignableRoles::allows($request->user(), $roles)) {
            throw ValidationException::withMessages(['roles' => 'You can only grant roles whose permissions you hold yourself.']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function present(Invitation $invitation): array
    {
        return [
            'id' => $invitation->id,
            'email' => $invitation->email,
            'roles' => $invitation->roles,
            'role_label' => InviteUser::roleLabel($invitation->roles),
            'status' => $invitation->status(),
            'invited_by' => $invitation->inviter?->name,
            'user' => $invitation->user?->only(['id', 'name']),
            'expires_at' => $invitation->expires_at->toIso8601String(),
            'accepted_at' => $invitation->accepted_at?->toIso8601String(),
            'created_at' => $invitation->created_at->toIso8601String(),
        ];
    }
}
