<?php

namespace Database\Factories;

use App\Models\Evaluation;
use App\Models\WeeklyCard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeeklyCard>
 */
class WeeklyCardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Ohne Projektzahlen, so wie bei allen Zielgruppen außer dem Praxissemester. Dafür withReviewFindings().
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'evaluation_id' => Evaluation::factory(),
            // je Bogen jede Woche nur einmal, deshalb verschiedene Wochen
            'week' => fake()->unique()->numberBetween(WeeklyCard::FIRST_WEEK, 9),
            'asked_unprompted_count' => fake()->numberBetween(0, WeeklyCard::MAX_DAYS_PER_WEEK),
            'self_tested_count' => fake()->numberBetween(0, WeeklyCard::MAX_DAYS_PER_WEEK),
            'needed_push_count' => fake()->numberBetween(0, WeeklyCard::MAX_DAYS_PER_WEEK),
            'talked_to_colleagues_count' => fake()->numberBetween(0, WeeklyCard::MAX_DAYS_PER_WEEK),
            'found_own_errors_count' => fake()->numberBetween(0, WeeklyCard::MAX_DAYS_PER_WEEK),
            'extra_initiative_count' => fake()->numberBetween(0, WeeklyCard::MAX_DAYS_PER_WEEK),
            'note' => fake()->sentence(),
        ];
    }

    /**
     * Eine Woche ohne ein einziges Kürzel.
     */
    public function withoutObservations(): static
    {
        return $this->state(fn (array $attributes) => array_fill_keys([
            'asked_unprompted_count',
            'self_tested_count',
            'needed_push_count',
            'talked_to_colleagues_count',
            'found_own_errors_count',
            'extra_initiative_count',
        ], 0));
    }

    /**
     * Mit abgeschlossenen Tickets und Reviewbefunden, wie beim Praxissemester.
     */
    public function withReviewFindings(): static
    {
        return $this->state(fn (array $attributes) => [
            'closed_tickets_count' => fake()->numberBetween(1, 6),
            'review_f_count' => fake()->numberBetween(0, 4),
            'review_t_count' => fake()->numberBetween(0, 4),
            'review_a_count' => fake()->numberBetween(0, 4),
            'review_d_count' => fake()->numberBetween(0, 4),
            'review_s_count' => fake()->numberBetween(0, 4),
            'review_w_count' => fake()->numberBetween(0, 2),
        ]);
    }
}
