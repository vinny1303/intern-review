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
            'requires_end_date' => false,
            // wie Festanstellung: mit Eichteil
            'has_calibration' => true,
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

    /**
     * Zielgruppe ohne Eichteil, z. B. Azubi-Anwärter. Der Prüfblick bleibt dann leer.
     */
    public function withoutCalibration(): static
    {
        return $this->state(fn (array $attributes) => [
            'has_calibration' => false,
        ]);
    }

    /**
     * Zielgruppe, bei der "bis" eingetragen wird, z. B. Praxissemester.
     */
    public function requiringEndDate(): static
    {
        return $this->state(fn (array $attributes) => [
            'requires_end_date' => true,
        ]);
    }
}
