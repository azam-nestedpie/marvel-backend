<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Invitation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'roles' => [Role::Editor->value],
            'token_hash' => Invitation::hashToken(Str::random(64)),
            'expires_at' => now()->addDays(3),
        ];
    }

    /**
     * Use a known plain token.
     */
    public function withToken(string $token): static
    {
        return $this->state(fn (array $attributes) => ['token_hash' => Invitation::hashToken($token)]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => ['expires_at' => now()->subMinute()]);
    }

    public function revoked(): static
    {
        return $this->state(fn (array $attributes) => ['revoked_at' => now()]);
    }
}
