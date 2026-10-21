<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * Testdaten: Abteilung Entwicklung mit einem Abteilungsleiter und einem Betreuer.
     *
     * Beide melden sich mit dem Passwort "password" an.
     */
    public function run(): void
    {
        $head = User::factory()->create([
            'name' => 'Test Abteilungsleiter',
            'email' => 'leiter@example.com',
        ]);

        $department = Department::factory()->create([
            'name' => 'Entwicklung',
            'head_id' => $head->id,
        ]);

        User::factory()->for($department)->create([
            'name' => 'Test Betreuer',
            'email' => 'betreuer@example.com',
        ]);
    }
}
