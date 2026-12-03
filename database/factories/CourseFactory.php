<?php

namespace Database\Factories;

use App\Enums\CourseLevel;
use App\Enums\DeliveryMode;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => ucwords(fake()->unique()->words(3, true)),
            'category' => fake()->randomElement(['Computer Basics', 'Office Productivity', 'Design', 'AI', 'Business']),
            'summary' => fake()->sentence(15),
            'description' => fake()->paragraphs(3, true),
            'curriculum' => fake()->sentences(6),
            'requirements' => fake()->sentences(2),
            'level' => fake()->randomElement(CourseLevel::cases()),
            'delivery_mode' => fake()->randomElement(DeliveryMode::cases()),
            'duration' => fake()->numberBetween(2, 12).' weeks',
            'fee' => fake()->randomFloat(2, 0, 500),
            'currency' => 'USD',
            'sort_order' => 0,
            'is_featured' => false,
            'is_published' => true,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes) => ['is_published' => false]);
    }
}
