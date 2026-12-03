<?php

namespace Database\Factories;

use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsletterSubscriber>
 */
class NewsletterSubscriberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->optional()->name(),
            'confirmed_at' => now(),
            'ip_address' => fake()->ipv4(),
        ];
    }

    public function unconfirmed(): static
    {
        return $this->state(fn (array $attributes) => ['confirmed_at' => null]);
    }

    public function unsubscribed(): static
    {
        return $this->state(fn (array $attributes) => ['unsubscribed_at' => now()]);
    }
}
