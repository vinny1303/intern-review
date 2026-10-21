<?php

namespace Database\Seeders;

use App\Enums\Area;
use App\Models\Criterion;
use Illuminate\Database\Seeder;

class CriterionSeeder extends Seeder
{
    /**
     * Die 16 Kriterien aus dem Blatt "Bewertungen" der Excel, in der Reihenfolge der Spalten.
     *
     * Der Prüfblick wird aus dem Eichteil berechnet (Treffer + 1).
     */
    public function run(): void
    {
        /** @var array<string, list<string>> $criteriaByArea */
        $criteriaByArea = [
            Area::Technical->value => [
                'Prüfblick',
                'Code-Verständnis',
                'Projekt-Verständnis',
                'Auftragsklarheit',
                'Werkzeugführung',
                'Testverhalten',
                'Ergebnisqualität',
            ],
            Area::WorkHabits->value => [
                'Nachfragen',
                'Mentoring-Aufwand',
                'Eigeninitiative',
                'Selbstständigkeit',
                'Sorgfalt',
            ],
            Area::Personal->value => [
                'Interaktion im Team',
                'Interesse über Aufgabe',
                'Umgang mit Rückmeldung',
                'Zusammenarbeit',
            ],
        ];

        foreach ($criteriaByArea as $area => $names) {
            foreach ($names as $index => $name) {
                Criterion::updateOrCreate(
                    ['area' => $area, 'name' => $name],
                    ['sort_order' => $index + 1, 'is_calculated' => $name === 'Prüfblick'],
                );
            }
        }
    }
}
