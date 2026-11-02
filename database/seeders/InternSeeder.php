<?php

namespace Database\Seeders;

use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationStatus;
use App\Models\Criterion;
use App\Models\DailyCard;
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
     *
     * Anna, Ben und Clara liegen um die laufende Woche herum. So gibt es nach migrate:fresh --seed immer
     * laufende Praktika, und Tageskarten lassen sich bis heute anlegen. Die Beispielzeile behält die Daten der Excel.
     */
    public function run(): void
    {
        $this->createExampleFromExcel();

        $azubi = InternshipType::where('name', 'Azubi-Anwärter')->sole();
        $permanent = InternshipType::where('name', 'Festanstellung / Dual-Studium')->sole();
        $twoWeeks = InternshipDuration::where('weeks', 2)->sole();
        $thisMonday = Carbon::today()->startOfWeek(Carbon::MONDAY);

        Intern::factory()
            ->for(User::where('email', 'betreuer@example.com')->sole(), 'mentor')
            ->for($permanent)
            ->for($twoWeeks)
            ->create(['first_name' => 'Anna', 'last_name' => 'Beispiel', 'start_date' => $thisMonday]);

        $ben = Intern::factory()
            ->for(User::where('email', 'betreuer2@example.com')->sole(), 'mentor')
            ->for($azubi)
            ->for($twoWeeks)
            ->has(Evaluation::factory()->state([
                'found_error_obvious' => true,
                'found_error_edge_case' => false,
                'found_error_illogical' => false,
            ]), 'evaluation')
            ->create(['first_name' => 'Ben', 'last_name' => 'Beispiel', 'start_date' => $thisMonday->copy()->subWeek()]);

        // Ben ist in der zweiten Woche: 6 Tageskarten, die letzte am Montag dieser Woche, also nie in der Zukunft
        $this->createDailyCards($ben->evaluation, [
            [0, 0, 2, 0, 0, 0, 'Brauchte Hilfe beim Einrichten der Umgebung.'],
            [1, 0, 1, 0, 0, 0, 'Hat gefragt, wofür die Migrationen gut sind.'],
            [0, 1, 1, 1, 0, 0, null],
            [0, 0, 0, 1, 1, 0, 'Hat einen Tippfehler im Formular selbst gefunden.'],
            [1, 1, 0, 0, 0, 0, null],
            [0, 0, 1, 0, 0, 1, 'Hat von sich aus eine Fehlermeldung ergänzt.'],
        ]);

        Intern::factory()
            ->for(User::where('email', 'betreuer.vertrieb@example.com')->sole(), 'mentor')
            ->for($permanent)
            ->for($twoWeeks)
            ->create(['first_name' => 'Clara', 'last_name' => 'Beispiel', 'start_date' => $thisMonday]);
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
            'found_error_obvious' => true,
            'found_error_edge_case' => true,
            'found_error_illogical' => false,
            'recommendation' => EvaluationRecommendation::Pursue,
            'justification' => 'Hat den Änderungsauftrag gezielt umgesetzt und den eingebauten Fehler selbst gefunden. '
                .'Fragt von selbst nach und redet mit den Kollegen.',
            'final_review_date' => '2026-09-25',
            // abgeschlossen und freigegeben, wie in der Excel; damit für alle gesperrt (O26)
            'status' => EvaluationStatus::Approved,
            'submitted_at' => '2026-09-25',
        ]);

        // Tageskarten T1 bis T10. Ihre Summen ergeben die Belegkarte der Excel:
        // NF 4, TE 6, AN 1, KO 3, SF 2, EI 2 bei 10 Beobachtungstagen
        $this->createDailyCards($evaluation, [
            [1, 0, 1, 0, 0, 0, 'Hat vor dem Start nach dem Datenmodell gefragt.'],
            [0, 1, 0, 1, 0, 0, 'Hat mit einem Kollegen über die Validierung gesprochen.'],
            [1, 1, 0, 0, 0, 0, null],
            [0, 0, 0, 0, 1, 0, 'Hat einen eigenen Fehler in der Berechnung gefunden.'],
            [1, 1, 0, 1, 0, 0, 'Wollte wissen, wie die Plattform aufgebaut ist.'],
            [0, 1, 0, 0, 0, 1, null],
            [1, 0, 0, 0, 1, 0, null],
            [0, 1, 0, 1, 0, 0, 'Hat sich die Tests der Kollegen angesehen.'],
            [0, 1, 0, 0, 0, 1, 'Hat ohne Auftrag eine Hilfeseite ergänzt.'],
            [0, 0, 0, 0, 0, 0, null],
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

    /**
     * Legt Tageskarten T1, T2, … an, an aufeinanderfolgenden Werktagen ab Beginn des Praktikums.
     *
     * @param  list<array{int, int, int, int, int, int, ?string}>  $days  je Tag: NF, TE, AN, KO, SF, EI, Satz
     */
    private function createDailyCards(Evaluation $evaluation, array $days): void
    {
        $startDate = $evaluation->intern->start_date;

        foreach ($days as $index => [$askedUnprompted, $selfTested, $neededPush, $talkedToColleagues, $foundOwnErrors, $extraInitiative, $note]) {
            DailyCard::create([
                'evaluation_id' => $evaluation->id,
                'day_number' => $index + 1,
                'observed_on' => $startDate->copy()->addWeekdays($index),
                'asked_unprompted_count' => $askedUnprompted,
                'self_tested_count' => $selfTested,
                'needed_push_count' => $neededPush,
                'talked_to_colleagues_count' => $talkedToColleagues,
                'found_own_errors_count' => $foundOwnErrors,
                'extra_initiative_count' => $extraInitiative,
                'note' => $note,
            ]);
        }
    }
}
