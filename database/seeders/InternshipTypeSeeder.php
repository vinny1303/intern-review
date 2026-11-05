<?php

namespace Database\Seeders;

use App\Enums\InternshipTypeThresholdRule;
use App\Models\InternshipType;
use Illuminate\Database\Seeder;

class InternshipTypeSeeder extends Seeder
{
    /**
     * Die fünf Zielgruppen aus dem Blatt "Listen" der Excel.
     *
     * Azubi-Anwärter und Festanstellung decken beide Schwellenregeln ab. Beim Praxissemester
     * wird "bis" eingetragen, und es ist höchstens ein n.b. je Bereich erlaubt.
     * Einen Eichteil (und damit einen Prüfblick) haben alle Zielgruppen mit Noten (O28).
     * Nur beim Praxissemester gehören zu den Wochenkarten Tickets und Reviewbefunde, und die Auszählung
     * ist erst ab 4 Wochenkarten belastbar (09, S. 2).
     * Schülerpraktikum und Orientierung haben keine Noten: Schwelle, Belastbar? und Eichteil entfallen.
     */
    public function run(): void
    {
        /** @var list<array{name: string, is_graded: bool, threshold_rule: ?InternshipTypeThresholdRule, max_not_observed_per_area: int, requires_end_date: bool, has_calibration: bool, has_review_findings: bool, min_weekly_cards: ?int}> $internshipTypes */
        $internshipTypes = [
            ['name' => 'Schülerpraktikum', 'is_graded' => false, 'threshold_rule' => null, 'max_not_observed_per_area' => 0, 'requires_end_date' => false, 'has_calibration' => false, 'has_review_findings' => false, 'min_weekly_cards' => null],
            ['name' => 'Orientierung', 'is_graded' => false, 'threshold_rule' => null, 'max_not_observed_per_area' => 0, 'requires_end_date' => false, 'has_calibration' => false, 'has_review_findings' => false, 'min_weekly_cards' => null],
            ['name' => 'Azubi-Anwärter', 'is_graded' => true, 'threshold_rule' => InternshipTypeThresholdRule::Apprentice, 'max_not_observed_per_area' => 2, 'requires_end_date' => false, 'has_calibration' => true, 'has_review_findings' => false, 'min_weekly_cards' => null],
            ['name' => 'Festanstellung / Dual-Studium', 'is_graded' => true, 'threshold_rule' => InternshipTypeThresholdRule::Employment, 'max_not_observed_per_area' => 2, 'requires_end_date' => false, 'has_calibration' => true, 'has_review_findings' => false, 'min_weekly_cards' => null],
            ['name' => 'Praxissemester', 'is_graded' => true, 'threshold_rule' => InternshipTypeThresholdRule::Employment, 'max_not_observed_per_area' => 1, 'requires_end_date' => true, 'has_calibration' => true, 'has_review_findings' => true, 'min_weekly_cards' => 4],
        ];

        foreach ($internshipTypes as $internshipType) {
            InternshipType::updateOrCreate(['name' => $internshipType['name']], $internshipType);
        }
    }
}
