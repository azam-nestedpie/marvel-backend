<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'name' => ucwords(fake()->unique()->words(3, true)),
            'summary' => fake()->sentence(12),
            'description' => fake()->paragraphs(3, true),
            'features' => fake()->sentences(4),
            'starting_price' => fake()->optional()->randomFloat(2, 50, 5000),
            'sort_order' => fake()->numberBetween(0, 20),
            'is_featured' => fake()->boolean(25),
            'is_active' => true,
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => ['is_featured' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
