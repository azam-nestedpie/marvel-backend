<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'author_id' => User::factory(),
            'post_category_id' => PostCategory::factory(),
            'title' => rtrim(fake()->unique()->sentence(6), '.'),
            'excerpt' => fake()->sentence(20),
            'body' => fake()->paragraphs(6, true),
            'status' => PostStatus::Published,
            'published_at' => fake()->dateTimeBetween('-1 year'),
            'reading_minutes' => fake()->numberBetween(2, 12),
            'is_featured' => false,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PostStatus::Draft,
            'published_at' => null,
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PostStatus::Scheduled,
            'published_at' => now()->addWeek(),
        ]);
    }
}
