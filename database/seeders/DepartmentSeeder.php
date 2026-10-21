<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * Testdaten: zwei Abteilungen mit je einem Abteilungsleiter und Betreuern.
     *
     * Alle melden sich mit dem Passwort "password" an.
     */
    public function run(): void
    {
        $this->createDepartment(
            'Entwicklung',
            ['name' => 'Test Abteilungsleiter', 'email' => 'leiter@example.com'],
            [
                ['name' => 'Test Betreuer', 'email' => 'betreuer@example.com'],
                ['name' => 'Test Betreuer 2', 'email' => 'betreuer2@example.com'],
            ],
        );

        $this->createDepartment(
            'Vertrieb',
            ['name' => 'Test Abteilungsleiter Vertrieb', 'email' => 'leiter.vertrieb@example.com'],
            [
                ['name' => 'Test Betreuer Vertrieb', 'email' => 'betreuer.vertrieb@example.com'],
            ],
        );
    }

    /**
     * Legt eine Abteilung mit Leiter und Betreuern an.
     *
     * @param  array{name: string, email: string}  $head
     * @param  list<array{name: string, email: string}>  $mentors
     */
    private function createDepartment(string $name, array $head, array $mentors): void
    {
        $department = Department::factory()->create([
            'name' => $name,
            'head_id' => User::factory()->create($head)->id,
        ]);

        foreach ($mentors as $mentor) {
            User::factory()->for($department)->create($mentor);
        }
    }
}
