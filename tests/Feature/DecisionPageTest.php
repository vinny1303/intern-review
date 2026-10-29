<?php

use App\Enums\EvaluationStatus;
use App\Models\Criterion;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\Score;
use App\Models\User;
use Database\Seeders\CriterionSeeder;

/*
 * Seite Entscheidung: oben, was das System ausrechnet, darunter die Empfehlung des Betreuers.
 * So sieht der Betreuer den Vorschlag, bevor er entscheidet, und kann bewusst abweichen.
 */

it('zeigt oben, was das System ausrechnet, mit Belastbar?, Schwelle und Vorschlag', function () {
    $this->seed();
    $intern = Intern::where('last_name', 'Praktikant')->sole();
    // Die Beispielzeile ist freigegeben und damit gesperrt. Zum Ansehen der Seite wieder in Arbeit.
    $intern->evaluation->update(['status' => EvaluationStatus::InProgress]);

    // In der Excel: fachlich 3,14 (O27, bei uns 3,17), Belastbar? ja, Schwelle erfüllt, Vorschlag weiterverfolgen
    $this->actingAs($intern->mentor)
        ->get(route('interns.evaluation.decision', $intern))
        ->assertOk()
        ->assertSeeInOrder([
            'Was das System ausrechnet',
            'Schnitt Fachlich', '3,17',
            'Belastbar?', 'ja',
            'Schwelle', 'erfüllt', 'Azubi-Regel',
            'Vorschlag:', 'weiterverfolgen',
            'Deine Entscheidung',
        ])
        ->assertDontSee('Vorläufig');
});

it('kennzeichnet den Vorschlag als vorläufig, solange Kriterien offen sind', function () {
    $this->seed(CriterionSeeder::class);
    $mentor = User::factory()->for(Department::factory())->create();
    $intern = Intern::factory()->for($mentor, 'mentor')->create();
    $evaluation = Evaluation::factory()->for($intern)->create();

    foreach (Criterion::gradable()->take(2)->get() as $criterion) {
        Score::factory()->for($evaluation)->for($criterion)->create(['grade' => 4]);
    }

    $this->actingAs($mentor)
        ->get(route('interns.evaluation.decision', $intern))
        ->assertSee('Vorläufig: noch 13 von 15 Kriterien offen.');
});
