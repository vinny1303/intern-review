<?php

namespace Database\Factories;

use App\Models\InternshipDuration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InternshipDuration>
 */
class InternshipDurationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'weeks' => fake()->unique()->numberBetween(1, 52),
        ];
    }
}
