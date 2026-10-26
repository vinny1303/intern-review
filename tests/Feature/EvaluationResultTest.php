<?php

use App\Enums\CriterionArea;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\Score;
use App\Services\EvaluationResult;

/*
 * Die drei Schnitte (Konzept, Kapitel 5, Auswertung; Roadmap-Schritt 6).
 * Mittel der gesetzten Noten je Bereich, auf 2 Stellen gerundet. n.b. zählt nicht mit.
 */

it('zählt n.b. nicht in den Schnitt', function () {
    // Fall aus der Aufgabe: vier Noten und ein n.b. ergeben den Schnitt aus vier Noten, nicht aus fünf
    $result = evaluationResultWithGrades([CriterionArea::Technical->value => [4, 3, 3, 2, 'n.b.']]);

    expect($result->average(CriterionArea::Technical))->toBe(3.0);
});

it('rundet den Schnitt auf zwei Stellen', function () {
    $result = evaluationResultWithGrades([CriterionArea::WorkHabits->value => [4, 3, 3]]);

    expect($result->average(CriterionArea::WorkHabits))->toBe(3.33);
});

it('lässt den Schnitt leer, solange im Bereich keine Note gesetzt ist', function (array $grades) {
    $result = evaluationResultWithGrades([CriterionArea::Personal->value => $grades]);

    expect($result->average(CriterionArea::Personal))->toBeNull();
})->with([
    'keine Note' => [[]],
    'nur n.b.' => [['n.b.', 'n.b.']],
]);

it('rechnet jeden Bereich nur mit seinen eigenen Noten', function () {
    $result = evaluationResultWithGrades([
        CriterionArea::Technical->value => [4, 4],
        CriterionArea::Personal->value => [1],
    ]);

    expect($result->average(CriterionArea::Technical))->toBe(4.0)
        ->and($result->average(CriterionArea::WorkHabits))->toBeNull()
        ->and($result->average(CriterionArea::Personal))->toBe(1.0);
});

it('lässt alle Schnitte leer, solange es noch keine Bewertung gibt', function () {
    $result = new EvaluationResult(null);

    foreach (CriterionArea::cases() as $area) {
        expect($result->average($area))->toBeNull();
    }
});

it('zählt n.b. über alle Bereiche', function () {
    $result = evaluationResultWithGrades([
        CriterionArea::Technical->value => [3, 'n.b.'],
        CriterionArea::WorkHabits->value => ['n.b.'],
        CriterionArea::Personal->value => [4, 'n.b.'],
    ]);

    expect($result->notObservedCount())->toBe(3);
});

it('zählt Noten 1 über alle Bereiche', function () {
    $result = evaluationResultWithGrades([
        CriterionArea::Technical->value => [1, 2],
        CriterionArea::WorkHabits->value => [1, 'n.b.'],
        CriterionArea::Personal->value => [1, 4],
    ]);

    expect($result->gradeOneCount())->toBe(3);
});

it('zählt Noten 4 nur im Fachlichen', function () {
    $result = evaluationResultWithGrades([
        CriterionArea::Technical->value => [4, 4, 3],
        CriterionArea::WorkHabits->value => [4],
        CriterionArea::Personal->value => [4],
    ]);

    expect($result->technicalGradeFourCount())->toBe(2);
});

it('zählt ohne Bewertung überall 0', function () {
    $result = new EvaluationResult(null);

    expect($result->notObservedCount())->toBe(0)
        ->and($result->gradeOneCount())->toBe(0)
        ->and($result->technicalGradeFourCount())->toBe(0);
});

it('rechnet die Beispielzeile aus der Excel nach', function () {
    $this->seed();
    $intern = Intern::where('last_name', 'Praktikant')->sole()->load('evaluation.scores.criterion');

    $result = $intern->evaluationResult();

    // Fachlich ohne Prüfblick, weil der Azubi-Anwärter keinen Eichteil hat.
    // Die Excel rechnet den Prüfblick 3 trotzdem mit ein und kommt auf 3,14 (offener Punkt O27).
    expect($result->average(CriterionArea::Technical))->toBe(3.17)
        ->and($result->average(CriterionArea::WorkHabits))->toBe(3.2)
        ->and($result->average(CriterionArea::Personal))->toBe(3.67)
        ->and($result->notObservedCount())->toBe(1)
        ->and($result->gradeOneCount())->toBe(0)
        ->and($result->technicalGradeFourCount())->toBe(1);
});

it('zeigt Schnitte und Zähler auf der Bogen-Übersicht', function () {
    $this->seed();
    $intern = Intern::where('last_name', 'Praktikant')->sole();

    $this->actingAs($intern->mentor)
        ->get(route('interns.evaluation.show', $intern))
        ->assertOk()
        ->assertSeeInOrder([
            'Auswertung',
            'Schnitt Fachlich', '3,17', 'Schnitt Sachlich', '3,20', 'Schnitt Persönlich', '3,67',
            'n.b. gesamt', '1', 'Noten 1', '0', 'Noten 4 im Fachlichen', '1',
        ]);
});

/**
 * Die Auswertung einer Bewertung mit den angegebenen Noten je Bereich. "n.b." heißt nicht beobachtet.
 *
 * @param  array<string, list<int|string>>  $gradesByArea  Bereich (gespeicherter Wert) => Noten
 */
function evaluationResultWithGrades(array $gradesByArea): EvaluationResult
{
    $evaluation = Evaluation::factory()->create();

    foreach ($gradesByArea as $area => $grades) {
        foreach ($grades as $grade) {
            $score = Score::factory()->for($evaluation)->for(Criterion::factory()->state(['area' => CriterionArea::from($area)]));

            if ($grade === 'n.b.') {
                $score->notObserved()->create();
            } else {
                $score->create(['grade' => $grade]);
            }
        }
    }

    return new EvaluationResult($evaluation->load('scores.criterion'));
}
