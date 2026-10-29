<?php

namespace Database\Seeders;

use App\Enums\InternshipTypeThresholdRule;
use App\Models\InternshipType;
use Illuminate\Database\Seeder;

class InternshipTypeSeeder extends Seeder
{
    /**
     * Die Zielgruppen für den Prototyp.
     *
     * Der Prototyp startet mit drei der fünf Zielgruppen aus dem Blatt "Listen" der Excel.
     * Azubi-Anwärter und Festanstellung decken beide Schwellenregeln ab. Beim Praxissemester
     * wird "bis" eingetragen, und es ist höchstens ein n.b. je Bereich erlaubt.
     * Einen Eichteil (und damit einen Prüfblick) haben nur Festanstellung und Praxissemester.
     * Schülerpraktikum und Orientierung folgen später als weitere Einträge.
     */
    public function run(): void
    {
        /** @var list<array{name: string, is_graded: bool, threshold_rule: ?InternshipTypeThresholdRule, max_not_observed_per_area: int, requires_end_date: bool, has_calibration: bool}> $internshipTypes */
        $internshipTypes = [
            ['name' => 'Azubi-Anwärter', 'is_graded' => true, 'threshold_rule' => InternshipTypeThresholdRule::Apprentice, 'max_not_observed_per_area' => 2, 'requires_end_date' => false, 'has_calibration' => false],
            ['name' => 'Festanstellung / Dual-Studium', 'is_graded' => true, 'threshold_rule' => InternshipTypeThresholdRule::Employment, 'max_not_observed_per_area' => 2, 'requires_end_date' => false, 'has_calibration' => true],
            ['name' => 'Praxissemester', 'is_graded' => true, 'threshold_rule' => InternshipTypeThresholdRule::Employment, 'max_not_observed_per_area' => 1, 'requires_end_date' => true, 'has_calibration' => true],
        ];

        foreach ($internshipTypes as $internshipType) {
            InternshipType::updateOrCreate(['name' => $internshipType['name']], $internshipType);
        }
    }
}
