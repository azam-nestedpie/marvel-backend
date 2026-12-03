<?php

namespace Database\Factories;

use App\Enums\BatchStatus;
use App\Models\Course;
use App\Models\CourseBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseBatch>
 */
class CourseBatchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsOn = fake()->dateTimeBetween('+1 week', '+3 months');

        return [
            'course_id' => Course::factory(),
            'name' => fake()->monthName().' '.$startsOn->format('Y').' Cohort',
            'starts_on' => $startsOn,
            'ends_on' => (clone $startsOn)->modify('+6 weeks'),
            'schedule' => 'Mon, Wed, Fri · 10:00–12:00',
            'venue' => fake()->optional()->streetAddress(),
            'capacity' => fake()->numberBetween(10, 40),
            'status' => BatchStatus::Open,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_on' => now()->subMonths(3),
            'ends_on' => now()->subMonth(),
            'status' => BatchStatus::Completed,
        ]);
    }
}
