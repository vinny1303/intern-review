<?php

use App\Enums\CriterionArea;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\InternshipType;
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
    $result = new EvaluationResult(null, InternshipType::factory()->make());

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
    $result = new EvaluationResult(null, InternshipType::factory()->make());

    expect($result->notObservedCount())->toBe(0)
        ->and($result->gradeOneCount())->toBe(0)
        ->and($result->technicalGradeFourCount())->toBe(0);
});

it('lässt Treffer und Prüfblick leer, solange der Eichteil nicht ausgefüllt ist', function () {
    // "Fertig, wenn" von Roadmap-Schritt 8: Ein leerer Eichteil ist keine Aussage, also nicht Note 1
    $result = evaluationResultWithGrades([CriterionArea::Technical->value => [3, 3]]);

    expect($result->calibrationHits())->toBeNull()
        ->and($result->calibrationGrade())->toBeNull()
        ->and($result->average(CriterionArea::Technical))->toBe(3.0);
});

it('rechnet den Prüfblick als Treffer + 1', function (array $answers, int $hits, int $grade) {
    $result = evaluationResultWithGrades([], calibrationAnswers(...$answers));

    expect($result->calibrationHits())->toBe($hits)
        ->and($result->calibrationGrade())->toBe($grade);
})->with([
    'keiner gefunden' => [[false, false, false], 0, 1],
    'zwei gefunden' => [[true, true, false], 2, 3],
    'alle drei gefunden' => [[true, true, true], 3, 4],
    'erst einer beantwortet' => [[true, null, null], 1, 2],
]);

it('hat ohne Eichteil in der Zielgruppe keinen Prüfblick, auch wenn Felder ausgefüllt sind', function () {
    $result = evaluationResultWithGrades(
        [CriterionArea::Technical->value => [3, 4]],
        calibrationAnswers(true, true, true),
        InternshipType::factory()->withoutCalibration()->create(),
    );

    expect($result->calibrationGrade())->toBeNull()
        ->and($result->average(CriterionArea::Technical))->toBe(3.5);
});

it('zählt den berechneten Prüfblick im Schnitt fachlich und in den Zählern mit', function () {
    $result = evaluationResultWithGrades(
        [CriterionArea::Technical->value => [3, 4, 3, 3, 3, 3]],
        calibrationAnswers(true, true, true),
    );

    // sechs Noten und der Prüfblick 4: 23 ÷ 7
    expect($result->average(CriterionArea::Technical))->toBe(3.29)
        ->and($result->technicalGradeFourCount())->toBe(2);
});

it('rechnet mit dem überschriebenen Prüfblick statt mit dem berechneten', function () {
    $result = evaluationResultWithGrades(
        [CriterionArea::Technical->value => [3, 3]],
        calibrationAnswers(true, true, false),
        calibrationOverride: 1,
    );

    expect($result->calibrationGrade())->toBe(3)
        ->and($result->calibrationGradeIsOverridden())->toBeTrue()
        ->and($result->average(CriterionArea::Technical))->toBe(2.33)
        ->and($result->gradeOneCount())->toBe(1);
});

it('zählt einen auf n.b. überschriebenen Prüfblick bei n.b. gesamt, nicht im Schnitt', function () {
    $result = evaluationResultWithGrades(
        [CriterionArea::Technical->value => [3, 3]],
        calibrationAnswers(true, true, false),
        calibrationOverride: 'n.b.',
    );

    expect($result->average(CriterionArea::Technical))->toBe(3.0)
        ->and($result->notObservedCount())->toBe(1);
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
 * Optional mit Eichteil, einer Zielgruppe (Standard: mit Eichteil) und einem von Hand gesetzten Prüfblick.
 *
 * @param  array<string, list<int|string>>  $gradesByArea  Bereich (gespeicherter Wert) => Noten
 * @param  array<string, bool|null>  $calibration  Felder des Eichteils, siehe calibrationAnswers()
 */
function evaluationResultWithGrades(
    array $gradesByArea,
    array $calibration = [],
    ?InternshipType $internshipType = null,
    int|string|null $calibrationOverride = null,
): EvaluationResult {
    $internshipType ??= InternshipType::factory()->create();
    $evaluation = Evaluation::factory()->for(Intern::factory()->for($internshipType))->create($calibration);

    if ($calibrationOverride !== null) {
        $override = Score::factory()->for($evaluation)->for(Criterion::factory()->state([
            'area' => CriterionArea::Technical,
            'is_calculated' => true,
        ]));

        if ($calibrationOverride === 'n.b.') {
            $override->notObserved()->create();
        } else {
            $override->create(['grade' => $calibrationOverride]);
        }
    }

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

    return new EvaluationResult($evaluation->load('scores.criterion'), $internshipType);
}
