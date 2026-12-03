<?php

namespace Database\Factories;

use App\Enums\Priority;
use App\Enums\ProjectRequestStatus;
use App\Models\ProjectRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectRequest>
 */
class ProjectRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'company' => fake()->company(),
            'company_website' => fake()->optional()->url(),
            'project_title' => ucfirst(fake()->words(4, true)),
            'description' => fake()->paragraphs(2, true),
            'budget_range' => fake()->randomElement(['< 500', '500 – 2,000', '2,000 – 10,000', '10,000+']),
            'timeline' => fake()->randomElement(['ASAP', '1 month', '1–3 months', '3+ months']),
            'preferred_start_date' => fake()->optional()->dateTimeBetween('now', '+2 months'),
            'status' => ProjectRequestStatus::New,
            'priority' => Priority::Normal,
            'consented_at' => now(),
            'ip_address' => fake()->ipv4(),
        ];
    }

    public function quoted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProjectRequestStatus::Quoted,
            'quoted_amount' => fake()->randomFloat(2, 300, 15000),
            'currency' => 'USD',
        ]);
    }
}
