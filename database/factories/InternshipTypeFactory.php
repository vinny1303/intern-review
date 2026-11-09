<?php

namespace Database\Factories;

use App\Enums\InternshipTypeThresholdRule;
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
            'is_graded' => true,
            // wie Festanstellung: strenge Schwellenregel
            'threshold_rule' => InternshipTypeThresholdRule::Employment,
            'max_not_observed_per_area' => 2,
            'requires_end_date' => false,
            // wie Festanstellung: mit Eichteil
            'has_calibration' => true,
            'has_review_findings' => false,
            'min_weekly_cards' => null,
        ];
    }

    /**
     * Wie das Praxissemester: Wochenkarten mit Tickets und Reviewbefunden,
     * belastbar ist die Auszählung erst ab 4 Wochenkarten (09, S. 3).
     */
    public function withReviewFindings(): static
    {
        return $this->state(fn (array $attributes) => [
            'has_review_findings' => true,
            'min_weekly_cards' => 4,
        ]);
    }

    /**
     * Zielgruppe ohne Noten, z. B. Schülerpraktikum. Schwelle und Belastbar? entfallen.
     */
    public function withoutGrades(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_graded' => false,
            'threshold_rule' => null,
            'has_calibration' => false,
        ]);
    }

    /**
     * Zielgruppe mit Noten, aber ohne Eichteil. Der Prüfblick bleibt dann leer.
     * Unter den angelegten Zielgruppen gibt es das seit O28 nicht mehr, die Regel soll trotzdem stimmen.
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
