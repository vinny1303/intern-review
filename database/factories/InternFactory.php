<?php

namespace Database\Factories;

use App\Models\Intern;
use App\Models\InternshipDuration;
use App\Models\InternshipType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Intern>
 */
class InternFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = Carbon::instance(fake()->dateTimeBetween('-2 months', '+1 month'))->startOfDay();

        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'start_date' => $startDate,
            'internship_duration_id' => InternshipDuration::factory(),
            // passend zur Dauer: von + Dauer − 1 Tag
            'end_date' => fn (array $attributes) => InternshipDuration::findOrFail($attributes['internship_duration_id'])
                ->lastDayFrom(Carbon::parse($attributes['start_date'])),
            'tasks' => fake()->sentence(),
            'tool' => fake()->word(),
            'internship_type_id' => InternshipType::factory(),
            'mentor_id' => User::factory(),
        ];
    }
}
