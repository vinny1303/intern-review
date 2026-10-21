<?php

namespace Database\Factories;

use App\Models\Evaluation;
use App\Models\Intern;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Evaluation>
 */
class EvaluationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Eine neue Bewertung ist leer und wird über das Praktikum hinweg gefüllt.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'intern_id' => Intern::factory(),
        ];
    }
}
