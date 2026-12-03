<?php

namespace Database\Factories;

use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inquiry>
 */
class InquiryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->optional()->phoneNumber(),
            'company' => fake()->optional()->company(),
            'subject' => fake()->sentence(6),
            'message' => fake()->paragraph(),
            'source' => 'contact_page',
            'status' => InquiryStatus::New,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }

    public function replied(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => InquiryStatus::Replied,
            'replied_at' => now(),
        ]);
    }
}
