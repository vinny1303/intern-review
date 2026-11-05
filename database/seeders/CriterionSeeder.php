<?php

namespace Database\Seeders;

use App\Enums\CriterionArea;
use App\Models\Criterion;
use Illuminate\Database\Seeder;

class CriterionSeeder extends Seeder
{
    /**
     * Die 16 Kriterien aus dem Blatt "Bewertungen" der Excel, in der Reihenfolge der Spalten.
     *
     * Der Prüfblick wird aus dem Eichteil berechnet (Treffer + 1).
     *
     * Aus der Belegkarte kommen die Noten nach der Tabelle in 09, S. 2: NF → Nachfragen, TE → Testverhalten,
     * AN → Mentoring-Aufwand und Selbstständigkeit, KO → Interaktion im Team, EI → Eigeninitiative.
     * Code-Verständnis nicht, SF stützt es dort nur (O21).
     *
     * Welches Kürzel zu welchem Kriterium gehört (observation_field), steht auf der Seite Einzelnoten
     * neben dem Kriterium. Dazu gehört auch SF bei Code-Verständnis, als Stütze.
     */
    public function run(): void
    {
        $basedOnObservations = ['Nachfragen', 'Testverhalten', 'Mentoring-Aufwand', 'Selbstständigkeit', 'Interaktion im Team', 'Eigeninitiative'];

        /** @var array<string, string> $observationFields Kriterium => Spalte der Tageskarte */
        $observationFields = [
            'Code-Verständnis' => 'found_own_errors_count',
            'Testverhalten' => 'self_tested_count',
            'Nachfragen' => 'asked_unprompted_count',
            'Mentoring-Aufwand' => 'needed_push_count',
            'Selbstständigkeit' => 'needed_push_count',
            'Eigeninitiative' => 'extra_initiative_count',
            'Interaktion im Team' => 'talked_to_colleagues_count',
        ];

        /** @var array<string, list<string>> $criteriaByArea */
        $criteriaByArea = [
            CriterionArea::Technical->value => [
                'Prüfblick',
                'Code-Verständnis',
                'Projekt-Verständnis',
                'Auftragsklarheit',
                'Werkzeugführung',
                'Testverhalten',
                'Ergebnisqualität',
            ],
            CriterionArea::WorkHabits->value => [
                'Nachfragen',
                'Mentoring-Aufwand',
                'Eigeninitiative',
                'Selbstständigkeit',
                'Sorgfalt',
            ],
            CriterionArea::Personal->value => [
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
                    [
                        'sort_order' => $index + 1,
                        'is_calculated' => $name === 'Prüfblick',
                        'based_on_observations' => in_array($name, $basedOnObservations, true),
                        'observation_field' => $observationFields[$name] ?? null,
                    ],
                );
            }
        }
    }
}
