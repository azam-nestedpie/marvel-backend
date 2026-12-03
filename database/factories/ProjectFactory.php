<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'title' => ucwords(fake()->unique()->words(4, true)),
            'client_name' => fake()->company(),
            'industry' => fake()->randomElement(['Education', 'Retail', 'Finance', 'Healthcare', 'NGO', 'Hospitality']),
            'summary' => fake()->sentence(15),
            'body' => fake()->paragraphs(4, true),
            'technologies' => fake()->randomElements(['Laravel', 'React', 'Vue', 'Flutter', 'MySQL', 'OpenAI', 'Figma'], 3),
            'project_url' => fake()->optional()->url(),
            'completed_on' => fake()->dateTimeBetween('-2 years'),
            'sort_order' => 0,
            'is_featured' => false,
            'is_published' => true,
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => ['is_featured' => true]);
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes) => ['is_published' => false]);
    }
}
