<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * Every account in the Marvel ecosystem: staff, clients, associates and students.
 * What an account can do is decided by its roles and their permissions.
 */
#[Fillable(['name', 'email', 'phone', 'avatar', 'department_id', 'password', 'is_active', 'last_login_at'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SuperAdmin->value);
    }

    public function canAccessAdmin(): bool
    {
        return $this->is_active && $this->can(Permission::AccessAdmin->value);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /**
     * Whether this account must set up two-factor authentication before using the admin panel.
     */
    public function mustEnableTwoFactor(): bool
    {
        return config('marvel.auth.enforce_two_factor')
            && ! $this->hasTwoFactorEnabled()
            && $this->hasAnyRole(Role::requiringTwoFactor());
    }

    /**
     * The most senior system role, used where a single label is shown.
     */
    public function primaryRole(): ?Role
    {
        $names = $this->getRoleNames();

        foreach (Role::cases() as $role) {
            if ($names->contains($role->value)) {
                return $role;
            }
        }

        return null;
    }

    /**
     * Permission names granted to this user (all of them for a Super Admin).
     *
     * @return list<string>
     */
    public function permissionNames(): array
    {
        return $this->isSuperAdmin()
            ? Permission::values()
            : $this->getAllPermissions()->pluck('name')->values()->all();
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    /**
     * @return HasMany<ProjectRequest, $this>
     */
    public function assignedProjectRequests(): HasMany
    {
        return $this->hasMany(ProjectRequest::class, 'assigned_to');
    }

    /**
     * @return HasMany<Inquiry, $this>
     */
    public function handledInquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class, 'handled_by');
    }

    /**
     * @return HasMany<ActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Accounts that can sign in to the admin panel.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function staff(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->permission(Permission::AccessAdmin->value)
            ->orWhereHas('roles', fn (Builder $roles) => $roles->where('name', Role::SuperAdmin->value)));
    }
}
