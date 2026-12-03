<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucwords(fake()->unique()->words(2, true)),
            'tagline' => fake()->sentence(),
            'summary' => fake()->paragraph(),
            'description' => fake()->paragraphs(3, true),
            'features' => fake()->sentences(5),
            'status' => fake()->randomElement(ProductStatus::cases()),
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
