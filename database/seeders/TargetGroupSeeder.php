<?php

namespace Database\Seeders;

use App\Models\TargetGroup;
use Illuminate\Database\Seeder;

class TargetGroupSeeder extends Seeder
{
    /**
     * Die Zielgruppen aus dem Blatt "Listen" der Excel.
     *
     * Beim Praxissemester gilt die strengere Grenze von 1 n.b. je Bereich.
     * Bei Schülerpraktikum und Orientierung entfallen Schwelle und "Belastbar?".
     */
    public function run(): void
    {
        /** @var list<array{name: string, threshold_applies: bool, max_not_observed_per_area: int}> $targetGroups */
        $targetGroups = [
            ['name' => 'Azubi-Anwärter', 'threshold_applies' => true, 'max_not_observed_per_area' => 2],
            ['name' => 'Festanstellung / Dual-Studium', 'threshold_applies' => true, 'max_not_observed_per_area' => 2],
            ['name' => 'Praxissemester', 'threshold_applies' => true, 'max_not_observed_per_area' => 1],
            ['name' => 'Schülerpraktikum', 'threshold_applies' => false, 'max_not_observed_per_area' => 2],
            ['name' => 'Orientierung', 'threshold_applies' => false, 'max_not_observed_per_area' => 2],
        ];

        foreach ($targetGroups as $targetGroup) {
            TargetGroup::updateOrCreate(['name' => $targetGroup['name']], $targetGroup);
        }
    }
}
