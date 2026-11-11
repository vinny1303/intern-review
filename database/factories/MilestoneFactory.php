<?php

namespace Database\Factories;

use App\Models\InternshipType;
use App\Models\Milestone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Milestone>
 */
class MilestoneFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 99);

        return [
            // wie Schülerpraktikum und Orientierung: ohne Noten
            'internship_type_id' => InternshipType::factory()->withoutGrades(),
            'code' => 'S'.$number,
            'name' => fake()->sentence(3),
            'sort_order' => $number,
        ];
    }
}
