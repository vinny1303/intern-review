<?php

namespace Database\Factories;

use App\Enums\EvaluationAskedWhenStuck;
use App\Enums\EvaluationSelfTyping;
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

    /**
     * Der Kurzbogen bei Zielgruppen ohne Noten ist ausgefüllt (08, S. 6 f.), mit KI-Nutzung.
     */
    public function withShortForm(): static
    {
        return $this->state(fn (array $attributes) => [
            'self_typing' => EvaluationSelfTyping::Mostly,
            'asked_when_stuck' => EvaluationAskedWhenStuck::OnlyWhenPrompted,
            'tried_beyond_task' => true,
            'ai_use_detected' => true,
            'ai_switched_to' => 'Aufgabe ohne Vorlage',
            'justification' => 'Interessiert, fragt viel. Versteht schnell. Arbeitet ordentlich.',
        ]);
    }
}
