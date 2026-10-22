<?php

namespace Database\Factories;

use App\Enums\CriterionArea;
use App\Models\Criterion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Criterion>
 */
class CriterionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'area' => fake()->randomElement(CriterionArea::cases()),
            'name' => fake()->unique()->words(2, true),
            'sort_order' => fake()->numberBetween(1, 10),
            'is_calculated' => false,
            'active' => true,
        ];
    }

    /**
     * Deaktiviertes Kriterium.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'active' => false,
        ]);
    }
}
