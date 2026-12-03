<?php

namespace Database\Factories;

use App\Enums\DeliveryMode;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\Course;
use App\Models\StudentRegistration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentRegistration>
 */
class StudentRegistrationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'full_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'gender' => fake()->optional()->randomElement(['male', 'female']),
            'date_of_birth' => fake()->optional()->dateTimeBetween('-40 years', '-15 years'),
            'city' => fake()->city(),
            'education_level' => fake()->randomElement(['Secondary', 'Diploma', 'Bachelor', 'Master']),
            'preferred_mode' => fake()->randomElement(DeliveryMode::cases()),
            'goals' => fake()->sentence(),
            'how_heard' => fake()->randomElement(['Facebook', 'Instagram', 'Friend', 'Website']),
            'status' => RegistrationStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'amount_paid' => 0,
            'consented_at' => now(),
            'ip_address' => fake()->ipv4(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RegistrationStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }
}
