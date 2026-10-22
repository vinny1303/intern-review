<?php

namespace Database\Factories;

use App\Models\InternshipType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InternshipType>
 */
class InternshipTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'threshold_applies' => true,
            'max_not_observed_per_area' => 2,
        ];
    }

    /**
     * Zielgruppe ohne Schwelle, z. B. Schülerpraktikum.
     */
    public function withoutThreshold(): static
    {
        return $this->state(fn (array $attributes) => [
            'threshold_applies' => false,
        ]);
    }
}
