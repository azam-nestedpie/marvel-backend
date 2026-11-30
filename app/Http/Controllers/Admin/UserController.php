<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Authorization\AssignableRoles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Accounts. New accounts are created only through invitations (the invitee
 * chooses their own password), so there is no "store" action here and
 * administrators never see or set other people's passwords.
 *
 * Guard rails:
 * - You cannot change your own roles or deactivate/delete yourself.
 * - You can only manage someone whose roles you could grant yourself, so an
 *   Administrator cannot touch a Super Admin.
 *
 * @extends ResourceController<User>
 */
class UserController extends ResourceController
{
    protected function model(): string
    {
        return User::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => $this->mediaRules(),
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'is_active' => ['boolean'],
            'roles' => ['sometimes', 'array', 'min:1'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
        ];
    }

    protected function prepare(array $data, Request $request, ?Model $model): array
    {
        $this->ensureCanManage($request, $model);

        $isSelf = $model->is($request->user());
        $rolesChanged = array_key_exists('roles', $data) && collect($data['roles'])->sort()->values()->all() !== $model->getRoleNames()->sort()->values()->all();

        if ($isSelf && ($rolesChanged || (array_key_exists('is_active', $data) && ! filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN)))) {
            throw ValidationException::withMessages(['roles' => 'You cannot change your own roles or deactivate your own account.']);
        }

        if ($rolesChanged && ! AssignableRoles::allows($request->user(), $data['roles'])) {
            throw ValidationException::withMessages(['roles' => 'You can only grant roles whose permissions you hold yourself.']);
        }

        return Arr::except($data, ['roles']);
    }

    protected function afterSave(Model $model, array $validated): void
    {
        if (array_key_exists('roles', $validated)) {
            $before = $model->getRoleNames()->all();
            $model->syncRoles($validated['roles']);

            if (array_diff($before, $validated['roles']) || array_diff($validated['roles'], $before)) {
                ActivityLogger::log('user.roles_changed', "Changed {$model->email}'s roles to ".implode(', ', $validated['roles']).'.', $model, ['before' => $before, 'after' => $validated['roles']]);
                $this->endSessions($model);
            }
        }

        if ($model->wasChanged('is_active') && ! $model->is_active) {
            ActivityLogger::log('user.deactivated', "Deactivated {$model->email}.", $model);
            $this->endSessions($model);
        }
    }

    public function destroy(Request $request, int $id): Response
    {
        $user = $this->findOrFail($id);
        $this->ensureCanManage($request, $user);

        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'You cannot delete your own account.']);
        }

        $this->endSessions($user);

        return parent::destroy($request, $id);
    }

    /**
     * For someone who lost their authenticator device: they will be asked to set it up again.
     */
    public function resetTwoFactor(Request $request, int $id): Response
    {
        $user = $this->findOrFail($id);
        $this->ensureCanManage($request, $user);

        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        $this->endSessions($user);

        ActivityLogger::log('user.two_factor_reset', "Reset two-factor authentication for {$user->email}.", $user);

        return response()->noContent();
    }

    public function sendPasswordReset(Request $request, int $id): JsonResponse
    {
        $user = $this->findOrFail($id);
        $this->ensureCanManage($request, $user);

        $status = Password::sendResetLink(['email' => $user->email]);

        abort_if($status !== Password::RESET_LINK_SENT, 429, __($status));

        ActivityLogger::log('user.password_reset_sent', "Sent a password reset link to {$user->email}.", $user);

        return response()->json(['message' => "A password reset link was emailed to {$user->email}."]);
    }

    private function ensureCanManage(Request $request, User $target): void
    {
        $actor = $request->user();

        if (! $target->is($actor) && ! AssignableRoles::allows($actor, $target->getRoleNames()->all())) {
            abort(403, 'You cannot manage an account with more privileges than your own.');
        }
    }

    /**
     * Sign the user out everywhere: browser sessions and API tokens.
     */
    private function endSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        $user->tokens()->delete();
    }

    protected function listRelations(): array
    {
        return ['roles:id,name', 'department:id,name'];
    }

    protected function customizeListQuery(Builder $query, Request $request): void
    {
        $query->when($request->filled('role'), fn (Builder $query) => $query->role($request->string('role')->value()));
    }

    protected function searchable(): array
    {
        return ['name', 'email'];
    }

    protected function filterable(): array
    {
        return ['is_active', 'department_id'];
    }

    protected function sortable(): array
    {
        return ['id', 'name', 'email', 'last_login_at', 'created_at'];
    }
}
