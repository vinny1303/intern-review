<?php

namespace Database\Seeders;

use App\Models\InternshipType;
use App\Models\Milestone;
use Illuminate\Database\Seeder;

class MilestoneSeeder extends Seeder
{
    /**
     * Die Etappen aus dem Kurzbogen (08, S. 6 f.). Sie kommen aus dem Aufgabenkatalog des Schülerpraktikums (15).
     *
     * Die Orientierung bekommt vorläufig dieselben: Laut 10 (Nachtrag 28.09.) verhält sie sich „genau wie das
     * Schülerpraktikum: Kurzbogen“. Ob ihr Fahrplan (29) andere Etappen hat, ist offen (O41). Dann ändert sich nur diese Liste.
     *
     * Erwartet, dass die Zielgruppen schon angelegt sind.
     */
    public function run(): void
    {
        $milestones = [
            'S1' => 'HTML-Tutorial durchgearbeitet',
            'S2' => 'eigene Vorstellungsseite steht',
            'S3' => 'Seite mit CSS gestaltet',
            'S4' => 'JavaScript-Tutorial durchgearbeitet',
            'S5' => 'Kontaktformular funktioniert',
            'S6' => 'Seite mit Bootstrap aufgewertet',
            'S7' => 'Kür begonnen',
        ];

        foreach (InternshipType::whereIn('name', ['Schülerpraktikum', 'Orientierung'])->get() as $internshipType) {
            foreach (array_keys($milestones) as $index => $code) {
                Milestone::updateOrCreate(
                    ['internship_type_id' => $internshipType->id, 'code' => $code],
                    ['name' => $milestones[$code], 'sort_order' => $index + 1],
                );
            }
        }
    }
}
