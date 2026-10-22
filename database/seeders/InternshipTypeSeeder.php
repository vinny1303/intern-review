<?php

namespace Database\Seeders;

use App\Models\InternshipType;
use Illuminate\Database\Seeder;

class InternshipTypeSeeder extends Seeder
{
    /**
     * Die Zielgruppen für den Prototyp.
     *
     * Der Prototyp startet mit zwei der fünf Zielgruppen aus dem Blatt "Listen" der Excel.
     * Sie decken beide Schwellenregeln ab: Azubi-Anwärter und Festanstellung.
     * Praxissemester, Schülerpraktikum und Orientierung folgen später als weitere Einträge.
     */
    public function run(): void
    {
        /** @var list<array{name: string, threshold_applies: bool, max_not_observed_per_area: int}> $internshipTypes */
        $internshipTypes = [
            ['name' => 'Azubi-Anwärter', 'threshold_applies' => true, 'max_not_observed_per_area' => 2],
            ['name' => 'Festanstellung / Dual-Studium', 'threshold_applies' => true, 'max_not_observed_per_area' => 2],
        ];

        foreach ($internshipTypes as $internshipType) {
            InternshipType::updateOrCreate(['name' => $internshipType['name']], $internshipType);
        }
    }
}
