<?php

namespace Database\Factories;

use App\Actions\Auth\SyncPermissions;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

/**
 * Users get the Content Editor role unless a state says otherwise.
 * Roles that require two-factor authentication (admin, superAdmin) come with
 * it already confirmed; use withoutTwoFactor() to test the setup flow.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'is_active' => true,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            SyncPermissions::ensure();

            if ($user->roles()->doesntExist()) {
                $user->assignRole(Role::Editor->value);
            }
        });
    }

    /**
     * Give the user exactly these roles.
     */
    public function withRoles(Role|string ...$roles): static
    {
        $names = array_map(fn (Role|string $role): string => $role instanceof Role ? $role->value : $role, $roles);

        return $this->afterCreating(function (User $user) use ($names): void {
            SyncPermissions::ensure();
            $user->syncRoles($names);
        });
    }

    public function admin(): static
    {
        return $this->withRoles(Role::Admin)->withTwoFactor();
    }

    public function superAdmin(): static
    {
        return $this->withRoles(Role::SuperAdmin)->withTwoFactor();
    }

    /**
     * Two-factor authentication set up and confirmed (with a known secret).
     */
    public function withTwoFactor(?string $secret = null): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt($secret ?? app(TwoFactorAuthenticationProvider::class)->generateSecretKey()),
            'two_factor_recovery_codes' => encrypt(json_encode(Collection::times(8, fn () => Str::random(10).'-'.Str::random(10))->all())),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function withoutTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);
    }

    /**
     * Indicate that the user account is deactivated.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
