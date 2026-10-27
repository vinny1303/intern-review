<?php

namespace Database\Factories;

use App\Models\DailyCard;
use App\Models\Evaluation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyCard>
 */
class DailyCardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'evaluation_id' => Evaluation::factory(),
            'day_number' => fake()->unique()->numberBetween(1, 10),
            'observed_on' => fake()->dateTimeBetween('-2 weeks', 'now'),
            'asked_unprompted_count' => fake()->numberBetween(0, 2),
            'self_tested_count' => fake()->numberBetween(0, 1),
            'needed_push_count' => fake()->numberBetween(0, 2),
            'talked_to_colleagues_count' => fake()->numberBetween(0, 2),
            'found_own_errors_count' => fake()->numberBetween(0, 1),
            'extra_initiative_count' => fake()->numberBetween(0, 1),
            'note' => fake()->sentence(),
        ];
    }

    /**
     * Ein Tag ohne einen einzigen Strich.
     */
    public function withoutObservations(): static
    {
        return $this->state(fn (array $attributes) => [
            'asked_unprompted_count' => 0,
            'self_tested_count' => 0,
            'needed_push_count' => 0,
            'talked_to_colleagues_count' => 0,
            'found_own_errors_count' => 0,
            'extra_initiative_count' => 0,
        ]);
    }
}
