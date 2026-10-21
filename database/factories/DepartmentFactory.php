<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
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
            'head_id' => User::factory(),
        ];
    }

    /**
     * Der Leiter gehört zu der Abteilung, die er leitet.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Department $department): void {
            $department->head->update(['department_id' => $department->id]);
        });
    }
}
