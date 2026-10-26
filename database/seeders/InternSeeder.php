<?php

namespace Database\Seeders;

use App\Enums\EvaluationRecommendation;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\InternshipDuration;
use App\Models\InternshipType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class InternSeeder extends Seeder
{
    /**
     * Testdaten: die Beispielzeile aus der Excel und weitere Praktikanten.
     *
     * Die Praktikanten verteilen sich so auf Betreuer und Abteilungen, dass sich
     * die Sichtbarkeit von Hand prüfen lässt. Erwartet, dass Zielgruppen, Dauern,
     * Kriterien und die Test-Benutzer bereits angelegt sind. "bis" ergibt sich aus von + Dauer.
     */
    public function run(): void
    {
        $this->createExampleFromExcel();

        $azubi = InternshipType::where('name', 'Azubi-Anwärter')->sole();
        $permanent = InternshipType::where('name', 'Festanstellung / Dual-Studium')->sole();
        $twoWeeks = InternshipDuration::where('weeks', 2)->sole();

        Intern::factory()
            ->for(User::where('email', 'betreuer@example.com')->sole(), 'mentor')
            ->for($permanent)
            ->for($twoWeeks)
            ->create(['first_name' => 'Anna', 'last_name' => 'Beispiel', 'start_date' => '2026-10-19']);

        Intern::factory()
            ->for(User::where('email', 'betreuer2@example.com')->sole(), 'mentor')
            ->for($azubi)
            ->for($twoWeeks)
            ->has(Evaluation::factory()->state([
                'observation_days' => 6,
                'found_error_obvious' => true,
                'found_error_edge_case' => false,
                'found_error_illogical' => false,
            ]), 'evaluation')
            ->create(['first_name' => 'Ben', 'last_name' => 'Beispiel', 'start_date' => '2026-10-12']);

        Intern::factory()
            ->for(User::where('email', 'betreuer.vertrieb@example.com')->sole(), 'mentor')
            ->for($permanent)
            ->for($twoWeeks)
            ->create(['first_name' => 'Clara', 'last_name' => 'Beispiel', 'start_date' => '2026-10-19']);
    }

    /**
     * Die Beispielzeile aus dem Blatt "Bewertungen" der Excel, mit abgeschlossener Bewertung.
     *
     * In der Excel endet sie am Freitag, 25.09. Nach der Regel von + Dauer − 1 Tag ist es Sonntag, 27.09.
     */
    private function createExampleFromExcel(): void
    {
        $twoWeeks = InternshipDuration::where('weeks', 2)->sole();
        $startDate = Carbon::parse('2026-09-14');

        $intern = Intern::create([
            'first_name' => 'Beispiel',
            'last_name' => 'Praktikant',
            'start_date' => $startDate,
            'end_date' => $twoWeeks->lastDayFrom($startDate),
            'internship_duration_id' => $twoWeeks->id,
            'tasks' => 'Projekt-Tool (Laravel), Runden 1–3',
            'tool' => 'noch festzulegen',
            'internship_type_id' => InternshipType::where('name', 'Azubi-Anwärter')->sole()->id,
            'mentor_id' => User::where('email', 'betreuer@example.com')->sole()->id,
        ]);

        $evaluation = $intern->evaluation()->create([
            'observation_days' => 10,
            'asked_unprompted_count' => 4,
            'self_tested_count' => 6,
            'needed_push_count' => 1,
            'talked_to_colleagues_count' => 3,
            'found_own_errors_count' => 2,
            'extra_initiative_count' => 2,
            'found_error_obvious' => true,
            'found_error_edge_case' => true,
            'found_error_illogical' => false,
            'recommendation' => EvaluationRecommendation::Pursue,
            'justification' => 'Hat den Änderungsauftrag gezielt umgesetzt und den eingebauten Fehler selbst gefunden. '
                .'Fragt von selbst nach und redet mit den Kollegen.',
            'final_review_date' => '2026-09-25',
        ]);

        /** @var array<string, int|null> $grades null bedeutet "n.b." */
        $grades = [
            'Code-Verständnis' => 3,
            'Projekt-Verständnis' => 4,
            'Auftragsklarheit' => 3,
            'Werkzeugführung' => 3,
            'Testverhalten' => 3,
            'Ergebnisqualität' => 3,
            'Nachfragen' => 4,
            'Mentoring-Aufwand' => 3,
            'Eigeninitiative' => 3,
            'Selbstständigkeit' => 3,
            'Sorgfalt' => 3,
            'Interaktion im Team' => 4,
            'Interesse über Aufgabe' => 4,
            'Umgang mit Rückmeldung' => 3,
            'Zusammenarbeit' => null,
        ];

        // Der Prüfblick wird berechnet und deshalb nicht als Einzelnote gespeichert.
        foreach (Criterion::where('is_calculated', false)->get() as $criterion) {
            $grade = $grades[$criterion->name];

            $evaluation->scores()->create([
                'criterion_id' => $criterion->id,
                'grade' => $grade,
                'not_observed' => $grade === null,
            ]);
        }
    }
}
