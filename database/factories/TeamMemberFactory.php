<?php

namespace Database\Factories;

use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamMember>
 */
class TeamMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'position' => fake()->jobTitle(),
            'bio' => fake()->paragraph(),
            'email' => fake()->optional()->safeEmail(),
            'social_links' => ['linkedin' => 'https://linkedin.com/in/'.fake()->userName()],
            'sort_order' => 0,
            'is_published' => true,
        ];
    }
}
