<?php

namespace Database\Seeders;

use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationStatus;
use App\Models\Criterion;
use App\Models\DailyCard;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\InternshipType;
use App\Models\User;
use App\Models\WeeklyCard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class InternSeeder extends Seeder
{
    /**
     * Testdaten: die Beispielzeile aus der Excel und weitere Praktikanten.
     *
     * Die Praktikanten verteilen sich so auf Betreuer und Abteilungen, dass sich
     * die Sichtbarkeit von Hand prüfen lässt. Erwartet, dass Zielgruppen, Kriterien, Etappen und
     * die Test-Benutzer bereits angelegt sind. Anna, Ben, Clara und Lena haben 2 Wochen (so legt die Factory
     * „bis“ an), Paula hat 9 Wochen.
     *
     * Anna, Ben, Clara, Lena und Paula liegen um die laufende Woche herum. So gibt es nach migrate:fresh --seed immer
     * laufende Praktika, und Tageskarten lassen sich bis heute anlegen. Die Beispielzeile behält die Daten der Excel.
     */
    public function run(): void
    {
        $this->createExampleFromExcel();

        $azubi = InternshipType::where('name', 'Azubi-Anwärter')->sole();
        $permanent = InternshipType::where('name', 'Festanstellung / Dual-Studium')->sole();
        $thisMonday = Carbon::today()->startOfWeek(Carbon::MONDAY);

        Intern::factory()
            ->for(User::where('email', 'betreuer@example.com')->sole(), 'mentor')
            ->for($permanent)
            ->create(['first_name' => 'Anna', 'last_name' => 'Beispiel', 'start_date' => $thisMonday]);

        $ben = Intern::factory()
            ->for(User::where('email', 'betreuer2@example.com')->sole(), 'mentor')
            ->for($azubi)
            ->has(Evaluation::factory()->state([
                'found_error_obvious' => true,
                'found_error_edge_case' => false,
                'found_error_illogical' => false,
            ]), 'evaluation')
            ->create(['first_name' => 'Ben', 'last_name' => 'Beispiel', 'start_date' => $thisMonday->copy()->subWeek()]);

        // Ben ist in der zweiten Woche: 6 Tageskarten, die letzte am Montag dieser Woche, also nie in der Zukunft
        $this->createDailyCards($ben->evaluation, [
            [0, 0, 1, 0, 0, 0, 'Brauchte Hilfe beim Einrichten der Umgebung.'],
            [1, 0, 1, 0, 0, 0, 'Hat gefragt, wofür die Migrationen gut sind.'],
            [0, 1, 1, 1, 0, 0, null],
            [0, 0, 0, 1, 1, 0, 'Hat einen Tippfehler im Formular selbst gefunden.'],
            [1, 1, 0, 0, 0, 0, null],
            [0, 0, 1, 0, 0, 1, 'Hat von sich aus eine Fehlermeldung ergänzt.'],
        ]);

        // Paula ist im Praxissemester in Woche 6: 10 Tageskarten aus Woche 1 und 2, dazu die Wochenkarten W3 bis W5 (09, S. 3)
        $praxissemester = InternshipType::where('name', 'Praxissemester')->sole();
        $paula = Intern::factory()
            ->for(User::where('email', 'betreuer@example.com')->sole(), 'mentor')
            ->for($praxissemester)
            ->has(Evaluation::factory(), 'evaluation')
            ->create([
                'first_name' => 'Paula',
                'last_name' => 'Beispiel',
                'start_date' => $thisMonday->copy()->subWeeks(5),
                // 9 Wochen: von + 9 Wochen − 1 Tag
                'end_date' => $thisMonday->copy()->addWeeks(4)->subDay(),
            ]);

        $this->createDailyCards($paula->evaluation, [
            [0, 0, 1, 0, 0, 0, 'Erster Tag, Umgebung eingerichtet.'],
            [1, 0, 1, 0, 0, 0, null],
            [0, 1, 1, 1, 0, 0, 'Hat das Bestandsprojekt zum Laufen gebracht.'],
            [1, 0, 0, 0, 1, 0, null],
            [0, 1, 1, 0, 0, 0, null],
            [1, 1, 0, 1, 0, 0, 'Fragt bei unklaren Tickets nach.'],
            [0, 0, 1, 0, 0, 1, null],
            [1, 1, 0, 0, 1, 0, null],
            [0, 1, 0, 1, 0, 0, null],
            [1, 1, 0, 0, 0, 1, 'Hat eine fehlende Prüfung von sich aus ergänzt.'],
        ]);
        $this->createWeeklyCards($paula->evaluation, [
            [3, 2, 2, 3, 1, 0, 0, 2, 4, 3, 2, 1, 'Braucht noch Anstoß bei größeren Tickets.'],
            [4, 3, 3, 1, 2, 1, 1, 3, 2, 2, 2, 0, 'Testet jetzt vor der Fertigmeldung.'],
            [5, 3, 4, 1, 3, 2, 1, 4, 1, 1, 2, 0, 'Bespricht Aufbaufragen von sich aus im Team.'],
        ]);

        Intern::factory()
            ->for(User::where('email', 'betreuer.vertrieb@example.com')->sole(), 'mentor')
            ->for($permanent)
            ->create(['first_name' => 'Clara', 'last_name' => 'Beispiel', 'start_date' => $thisMonday]);

        // Lena ist im Schülerpraktikum in Woche 2 und hat S1 bis S3 erreicht, zuletzt am Montag dieser Woche (Kurzbogen, 08, S. 6 f.)
        $lena = Intern::factory()
            ->for(User::where('email', 'betreuer2@example.com')->sole(), 'mentor')
            ->for(InternshipType::where('name', 'Schülerpraktikum')->sole())
            ->has(Evaluation::factory(), 'evaluation')
            ->create(['first_name' => 'Lena', 'last_name' => 'Beispiel', 'start_date' => $thisMonday->copy()->subWeek()]);

        $milestones = $lena->internshipType->milestones->keyBy('code');
        $lena->evaluation->milestones()->attach([
            $milestones['S1']->id => ['reached_on' => $thisMonday->copy()->subWeek()->addDay()],
            $milestones['S2']->id => ['reached_on' => $thisMonday->copy()->subWeek()->addDays(3)],
            $milestones['S3']->id => ['reached_on' => $thisMonday],
        ]);
    }

    /**
     * Die Beispielzeile aus dem Blatt „Bewertungen“ der Excel, mit abgeschlossener Bewertung.
     *
     * Von Montag, 14.09., bis Freitag, 25.09., wie in der Excel. Das sind 2 Wochen.
     */
    private function createExampleFromExcel(): void
    {
        $startDate = Carbon::parse('2026-09-14');

        $intern = Intern::create([
            'first_name' => 'Beispiel',
            'last_name' => 'Praktikant',
            'start_date' => $startDate,
            'end_date' => Carbon::parse('2026-09-25'),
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

        // Der Prüfblick wird aus dem Eichteil berechnet. Eine Einzelnote bekäme er nur, wenn der Betreuer ihn überschreibt.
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
     * Wochenkarten ab W3 (09, S. 3). Je Zeile: Woche, die sechs Kürzel als Tage der Woche (NF, TE, AN, KO, SF, EI),
     * abgeschlossene Tickets, die Reviewbefunde F, T, A und W und ein Satz.
     * D und S bleiben leer, was sie bedeuten, ist offen (O17).
     *
     * @param  list<array{int, int, int, int, int, int, int, int, int, int, int, int, string}>  $weeks
     */
    private function createWeeklyCards(Evaluation $evaluation, array $weeks): void
    {
        foreach ($weeks as [$week, $askedUnprompted, $selfTested, $neededPush, $talkedToColleagues, $foundOwnErrors, $extraInitiative, $closedTickets, $reviewF, $reviewT, $reviewA, $reviewW, $note]) {
            WeeklyCard::create([
                'evaluation_id' => $evaluation->id,
                'week' => $week,
                'asked_unprompted_count' => $askedUnprompted,
                'self_tested_count' => $selfTested,
                'needed_push_count' => $neededPush,
                'talked_to_colleagues_count' => $talkedToColleagues,
                'found_own_errors_count' => $foundOwnErrors,
                'extra_initiative_count' => $extraInitiative,
                'closed_tickets_count' => $closedTickets,
                'review_f_count' => $reviewF,
                'review_t_count' => $reviewT,
                'review_a_count' => $reviewA,
                'review_w_count' => $reviewW,
                'note' => $note,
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
