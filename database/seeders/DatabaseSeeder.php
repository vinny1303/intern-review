<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // Stammdaten aus der Excel
            InternshipTypeSeeder::class,
            InternshipDurationSeeder::class,
            CriterionSeeder::class,

            // Testdaten
            DepartmentSeeder::class,
            InternSeeder::class,
        ]);
    }
}
