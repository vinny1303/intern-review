<?php

namespace Database\Factories;

use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\Score;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Score>
 */
class ScoreFactory extends Factory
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
            'criterion_id' => Criterion::factory(),
            'grade' => fake()->numberBetween(1, 4),
            'not_observed' => false,
        ];
    }

    /**
     * Kriterium nicht beobachtet („n.b.“): keine Note.
     */
    public function notObserved(): static
    {
        return $this->state(fn (array $attributes) => [
            'grade' => null,
            'not_observed' => true,
        ]);
    }
}
