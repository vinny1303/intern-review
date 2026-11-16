<?php

use App\Enums\CriterionArea;
use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationReliability;
use App\Enums\EvaluationStatus;
use App\Enums\EvaluationThreshold;
use App\Enums\InternshipTypeThresholdRule;
use App\Models\Criterion;
use App\Models\DailyCard;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\InternshipType;
use App\Models\Score;
use App\Models\WeeklyCard;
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

it('zeigt den von Hand gesetzten Prüfblick als Note oder n.b. und sonst nichts', function (int|string|null $calibrationOverride, ?string $label) {
    $result = evaluationResultWithGrades([], calibrationAnswers(true, true, false), calibrationOverride: $calibrationOverride);

    expect($result->calibrationOverrideLabel())->toBe($label);
})->with([
    'berechnet, nicht überschrieben' => [null, null],
    'Note 2 von Hand' => [2, '2'],
    'n.b. von Hand' => ['n.b.', 'n.b.'],
]);

it('rechnet die Beispielzeile aus der Excel nach', function () {
    $this->seed();
    $intern = Intern::where('last_name', 'Praktikant')->sole()->load('evaluation.scores.criterion');

    $result = $intern->evaluationResult();

    // Fachlich mit dem Prüfblick 3 aus dem Eichteil (2 von 3 Fehlern), wie in der Excel (O27, O28)
    expect($result->average(CriterionArea::Technical))->toBe(3.14)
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
            'Schnitt Fachlich', '3,14', 'Schnitt Sachlich', '3,20', 'Schnitt Persönlich', '3,67',
            'n.b. gesamt', '1', 'Noten 1', '0', 'Noten 4 im Fachlichen', '1',
            'Beobachtungstage', '10', 'TE-Anteil', '60 %', 'AN je Tag', '0,10',
        ]);
});

/*
 * Auszählung der Belegkarte (Konzept, Kapitel 5, Belegkarte; Roadmap-Schritt 7, Teil 3).
 * Beobachtungstage, Summen je Kürzel, TE-Anteil und AN je Tag aus den Tageskarten.
 */

it('zählt die Tageskarten als Beobachtungstage', function () {
    $result = evaluationResultWithDailyCards([[], [], []]);

    expect($result->observationDays())->toBe(3);
});

it('hat ohne Bewertung 0 Beobachtungstage', function () {
    $result = new EvaluationResult(null, InternshipType::factory()->make());

    expect($result->observationDays())->toBe(0);
});

it('zählt je Kürzel die Tage, an denen es angekreuzt ist', function () {
    $result = evaluationResultWithDailyCards([
        ['needed_push_count' => 1, 'asked_unprompted_count' => 1],
        ['needed_push_count' => 1],
        [],
    ]);

    expect($result->observationSum('needed_push_count'))->toBe(2)
        ->and($result->observationSum('asked_unprompted_count'))->toBe(1)
        ->and($result->observationSum('extra_initiative_count'))->toBe(0);
});

it('hat ohne Tageskarten bei jedem Kürzel die Summe 0', function () {
    $result = evaluationResultWithDailyCards([]);

    foreach (array_keys(DailyCard::COUNT_FIELDS) as $countField) {
        expect($result->observationSum($countField))->toBe(0);
    }
});

it('teilt beim TE-Anteil die Tage mit TE durch die Beobachtungstage', function () {
    // 2 von 4 Tagen mit TE
    $result = evaluationResultWithDailyCards([
        ['self_tested_count' => 1],
        [],
        ['self_tested_count' => 1],
        [],
    ]);

    expect($result->selfTestedShare())->toBe(0.5);
});

it('rundet den TE-Anteil nicht', function () {
    $result = evaluationResultWithDailyCards([['self_tested_count' => 1], [], []]);

    expect($result->selfTestedShare())->toBe(1 / 3);
});

it('lässt den TE-Anteil ohne Beobachtungstage leer', function () {
    expect(evaluationResultWithDailyCards([])->selfTestedShare())->toBeNull();
});

it('teilt bei AN je Tag die Tage mit AN durch die Beobachtungstage', function () {
    $result = evaluationResultWithDailyCards([['needed_push_count' => 1], ['needed_push_count' => 1], [], []]);

    expect($result->neededPushPerDay())->toBe(0.5);
});

it('rundet AN je Tag auf zwei Stellen', function () {
    $result = evaluationResultWithDailyCards([['needed_push_count' => 1], [], []]);

    expect($result->neededPushPerDay())->toBe(0.33);
});

it('lässt AN je Tag ohne Beobachtungstage leer', function () {
    expect(evaluationResultWithDailyCards([])->neededPushPerDay())->toBeNull();
});

it('rechnet die Belegkarte der Beispielzeile aus der Excel nach', function () {
    $this->seed();
    $intern = Intern::where('last_name', 'Praktikant')->sole()->load('evaluation.dailyCards');

    $result = $intern->evaluationResult();

    // In der Excel: 10 Beobachtungstage, NF 4, TE 6, AN 1, KO 3, SF 2, EI 2, TE-Anteil 60 %, AN je Tag 0,10
    expect($result->observationDays())->toBe(10)
        ->and($result->observationSum('asked_unprompted_count'))->toBe(4)
        ->and($result->observationSum('self_tested_count'))->toBe(6)
        ->and($result->observationSum('needed_push_count'))->toBe(1)
        ->and($result->observationSum('talked_to_colleagues_count'))->toBe(3)
        ->and($result->observationSum('found_own_errors_count'))->toBe(2)
        ->and($result->observationSum('extra_initiative_count'))->toBe(2)
        ->and($result->selfTestedShare())->toBe(0.6)
        ->and($result->neededPushPerDay())->toBe(0.1);
});

/*
 * Auszählung nicht belastbar (O20, O21; Aufgabe S. 2, 09 S. 2): Unter 4 Beobachtungstagen
 * zählen die Noten der Kriterien aus der Belegkarte als n.b.
 */

it('hält die Auszählung erst ab 4 Beobachtungstagen für belastbar', function (int $dailyCardCount, bool $expected) {
    expect(evaluationResultWithObservationGrades($dailyCardCount)->isObservationCountReliable())->toBe($expected);
})->with([
    'keine Tageskarte' => [0, false],
    '3 Tageskarten' => [3, false],
    '4 Tageskarten' => [4, true],
]);

it('zählt unter 4 Beobachtungstagen die Noten aus der Belegkarte als n.b.', function () {
    // Nachfragen 4 kommt aus der Belegkarte und zählt als n.b., Sorgfalt 2 zählt weiter
    $result = evaluationResultWithObservationGrades(3);

    expect($result->average(CriterionArea::WorkHabits))->toBe(2.0)
        ->and($result->notObservedCount(CriterionArea::WorkHabits))->toBe(1);
});

it('rechnet ab 4 Beobachtungstagen wieder mit der eingetragenen Note', function () {
    $result = evaluationResultWithObservationGrades(4);

    expect($result->average(CriterionArea::WorkHabits))->toBe(3.0)
        ->and($result->notObservedCount(CriterionArea::WorkHabits))->toBe(0);
});

/*
 * Wochenkarten (Roadmap 14; 09 S. 3; O16, O20): Eine Wochenkarte zählt als 5 Beobachtungstage,
 * ihre Kürzel als Tage der Woche. Beim Praxissemester entscheiden 4 Wochenkarten über die Auszählung.
 */

it('zählt eine Wochenkarte als 5 Beobachtungstage', function () {
    expect(evaluationResultWithCards([[], []], [[]])->observationDays())->toBe(7);
});

it('zählt in Summen und Anteilen die Tage der Wochenkarten mit', function () {
    // TE an 1 von 2 Tagen der Tageskarten und an 3 Tagen der Wochenkarte: TE an 4 von 7 Tagen
    $result = evaluationResultWithCards([['self_tested_count' => 1], []], [['self_tested_count' => 3, 'needed_push_count' => 2]]);

    expect($result->observationSum('self_tested_count'))->toBe(4)
        ->and($result->selfTestedShare())->toBe(4 / 7)
        ->and($result->neededPushPerDay())->toBe(0.29);
});

it('hält beim Praxissemester die Auszählung erst ab 4 Wochenkarten für belastbar', function (int $weeklyCardCount, bool $expected) {
    // 10 Tageskarten allein reichen nicht, es zählen die Wochenkarten
    $result = evaluationResultWithCards(
        array_fill(0, 10, []),
        array_fill(0, $weeklyCardCount, []),
        InternshipType::factory()->withReviewFindings()->create(),
    );

    expect($result->isObservationCountReliable())->toBe($expected);
})->with([
    '3 Wochenkarten' => [3, false],
    '4 Wochenkarten' => [4, true],
]);

it('zählt n.b. auch je Bereich', function () {
    $result = evaluationResultWithGrades([
        CriterionArea::Technical->value => [3, 'n.b.'],
        CriterionArea::Personal->value => ['n.b.', 'n.b.', 4],
    ]);

    expect($result->notObservedCount(CriterionArea::Technical))->toBe(1)
        ->and($result->notObservedCount(CriterionArea::WorkHabits))->toBe(0)
        ->and($result->notObservedCount(CriterionArea::Personal))->toBe(2)
        ->and($result->notObservedCount())->toBe(3);
});

/*
 * Belastbar? (Roadmap-Schritt 9; Aufgabe S. 3, 10 S. 4 und S. 7).
 * Hat ein einzelner Bereich mehr n.b. als die Zielgruppe erlaubt, ist die Bewertung nicht belastbar.
 */

it('ist belastbar, wenn sich die n.b. auf die Bereiche verteilen', function () {
    // Abnahmekriterium der Aufgabe: drei n.b. auf drei Bereiche verteilt schlagen nicht an
    $result = evaluationResultWithGrades([
        CriterionArea::Technical->value => [3, 'n.b.'],
        CriterionArea::WorkHabits->value => [3, 'n.b.'],
        CriterionArea::Personal->value => [3, 'n.b.'],
    ]);

    expect($result->reliability())->toBe(EvaluationReliability::Reliable);
});

it('ist nicht belastbar, wenn ein Bereich zu viele n.b. hat', function () {
    $result = evaluationResultWithGrades([
        CriterionArea::Technical->value => [3, 4],
        CriterionArea::Personal->value => ['n.b.', 'n.b.', 'n.b.', 3],
    ]);

    expect($result->reliability())->toBe(EvaluationReliability::NotReliable);
});

it('nimmt die Grenze für n.b. je Bereich von der Zielgruppe', function (int $maxNotObservedPerArea, EvaluationReliability $expected) {
    // Abnahmekriterium der Aufgabe: zwei n.b. in einem Bereich sind beim Praxissemester (Grenze 1)
    // schon zu viele, bei den übrigen Zielgruppen (Grenze 2) noch nicht
    $result = evaluationResultWithGrades(
        [CriterionArea::WorkHabits->value => ['n.b.', 'n.b.', 3]],
        internshipType: InternshipType::factory()->create(['max_not_observed_per_area' => $maxNotObservedPerArea]),
    );

    expect($result->reliability())->toBe($expected);
})->with([
    'übrige Zielgruppen, Grenze 2' => [2, EvaluationReliability::Reliable],
    'Praxissemester, Grenze 1' => [1, EvaluationReliability::NotReliable],
]);

it('bleibt leer, solange noch nichts eingetragen ist', function () {
    expect(evaluationResultWithGrades([])->reliability())->toBeNull()
        ->and((new EvaluationResult(null, InternshipType::factory()->make()))->reliability())->toBeNull();
});

it('ist nicht belastbar, wenn alle Noten n.b. sind', function () {
    // Härtefall aus der Aufgabe. Die Excel bliebe hier leer, wir zeigen es an.
    $result = evaluationResultWithGrades([
        CriterionArea::Technical->value => array_fill(0, 6, 'n.b.'),
        CriterionArea::WorkHabits->value => array_fill(0, 5, 'n.b.'),
        CriterionArea::Personal->value => array_fill(0, 4, 'n.b.'),
    ]);

    expect($result->reliability())->toBe(EvaluationReliability::NotReliable);
});

it('entfällt bei Zielgruppen ohne Noten, auch wenn noch nichts eingetragen ist', function () {
    $result = evaluationResultWithGrades([], internshipType: InternshipType::factory()->withoutGrades()->create());

    expect($result->reliability())->toBe(EvaluationReliability::NotApplicable);
});

it('zählt einen auf n.b. überschriebenen Prüfblick bei Belastbar? im Fachlichen mit', function () {
    // zwei n.b. im Fachlichen und der Prüfblick auf n.b. ergeben drei
    $result = evaluationResultWithGrades(
        [CriterionArea::Technical->value => [3, 'n.b.', 'n.b.']],
        calibrationAnswers(true, true, false),
        calibrationOverride: 'n.b.',
    );

    expect($result->reliability())->toBe(EvaluationReliability::NotReliable);
});

it('rechnet Belastbar? der Beispielzeile aus der Excel nach', function () {
    $this->seed();
    $intern = Intern::where('last_name', 'Praktikant')->sole()->load('evaluation.scores.criterion');

    // In der Excel: Belastbar? = ja, bei einem n.b. (Zusammenarbeit)
    expect($intern->evaluationResult()->reliability())->toBe(EvaluationReliability::Reliable);
});

/*
 * Schwelle (Roadmap-Schritt 9; Aufgabe S. 3, 08 S. 6, 10 S. 5).
 * Welche Regel gilt, steht an der Zielgruppe: Azubi-Regel oder Festanstellungs-Regel.
 */

it('erfüllt die Azubi-Regel ab fachlich 3 ohne 1 im Sachlichen', function () {
    $result = evaluationResultWithGrades(
        [CriterionArea::Technical->value => [3, 3], CriterionArea::WorkHabits->value => [2, 3]],
        internshipType: internshipTypeWithThresholdRule(InternshipTypeThresholdRule::Apprentice),
    );

    expect($result->threshold())->toBe(EvaluationThreshold::Met);
});

it('erfüllt die Azubi-Regel nicht unter fachlich 3 oder mit einer 1 im Sachlichen', function (array $gradesByArea) {
    $result = evaluationResultWithGrades(
        $gradesByArea,
        internshipType: internshipTypeWithThresholdRule(InternshipTypeThresholdRule::Apprentice),
    );

    expect($result->threshold())->toBe(EvaluationThreshold::NotMet);
})->with([
    'fachlich 2,67' => [[CriterionArea::Technical->value => [3, 3, 2]]],
    'eine 1 im Sachlichen' => [[CriterionArea::Technical->value => [4, 4], CriterionArea::WorkHabits->value => [1, 3]]],
]);

it('übersieht bei der Azubi-Regel eine 1 außerhalb des Sachlichen', function () {
    $result = evaluationResultWithGrades(
        [CriterionArea::Technical->value => [3, 3], CriterionArea::Personal->value => [1]],
        internshipType: internshipTypeWithThresholdRule(InternshipTypeThresholdRule::Apprentice),
    );

    expect($result->threshold())->toBe(EvaluationThreshold::Met);
});

it('erfüllt die Festanstellungs-Regel genau an den Grenzen', function () {
    // fachlich 3,5 mit zwei 4, keine 1, persönlich 3,0
    $result = evaluationResultWithGrades([
        CriterionArea::Technical->value => [4, 4, 3, 3],
        CriterionArea::WorkHabits->value => [2],
        CriterionArea::Personal->value => [3, 3],
    ], internshipType: internshipTypeWithThresholdRule(InternshipTypeThresholdRule::Employment));

    expect($result->threshold())->toBe(EvaluationThreshold::Met);
});

it('erfüllt die Festanstellungs-Regel nicht, wenn eine Bedingung fehlt', function (array $gradesByArea) {
    $result = evaluationResultWithGrades(
        $gradesByArea,
        internshipType: internshipTypeWithThresholdRule(InternshipTypeThresholdRule::Employment),
    );

    expect($result->threshold())->toBe(EvaluationThreshold::NotMet);
})->with([
    'fachlich 3,33' => [[CriterionArea::Technical->value => [4, 3, 3], CriterionArea::Personal->value => [3]]],
    'eine 1 im Persönlichen' => [[CriterionArea::Technical->value => [4, 4], CriterionArea::Personal->value => [1, 4, 4, 4]]],
    'persönlich 2,5' => [[CriterionArea::Technical->value => [4, 4], CriterionArea::Personal->value => [3, 2]]],
    'noch keine persönliche Note (O29)' => [[CriterionArea::Technical->value => [4, 4]]],
    'alles Persönliche n.b. (O29)' => [[CriterionArea::Technical->value => [4, 4], CriterionArea::Personal->value => ['n.b.', 'n.b.']]],
]);

it('lässt die Schwelle leer, solange es keinen Schnitt fachlich gibt', function (InternshipTypeThresholdRule $rule) {
    $result = evaluationResultWithGrades(
        [CriterionArea::Personal->value => [4, 4], CriterionArea::Technical->value => ['n.b.']],
        internshipType: internshipTypeWithThresholdRule($rule),
    );

    expect($result->threshold())->toBeNull();
})->with([
    'Azubi-Regel' => [InternshipTypeThresholdRule::Apprentice],
    'Festanstellungs-Regel' => [InternshipTypeThresholdRule::Employment],
]);

it('lässt die Schwelle bei Zielgruppen ohne Noten entfallen', function () {
    $result = evaluationResultWithGrades([], internshipType: InternshipType::factory()->withoutGrades()->create());

    expect($result->threshold())->toBe(EvaluationThreshold::NotApplicable);
});

it('rechnet die Schwelle der Beispielzeile aus der Excel nach', function () {
    $this->seed();
    $intern = Intern::where('last_name', 'Praktikant')->sole()->load('evaluation.scores.criterion');

    // In der Excel: Schwelle = erfüllt (Azubi-Anwärter, fachlich über 3, keine 1 im Sachlichen)
    expect($intern->evaluationResult()->threshold())->toBe(EvaluationThreshold::Met);
});

/*
 * Vorschlag (Roadmap-Schritt 9; Aufgabe S. 3, 10 S. 5).
 * Schwelle erfüllt → weiterverfolgen. Nicht erfüllt: ab fachlich 2,5 offen, darunter nicht weiterverfolgen.
 */

it('schlägt weiterverfolgen vor, wenn die Schwelle erfüllt ist', function () {
    $result = evaluationResultWithGrades(
        [CriterionArea::Technical->value => [3, 3]],
        internshipType: internshipTypeWithThresholdRule(InternshipTypeThresholdRule::Apprentice),
    );

    expect($result->proposal())->toBe(EvaluationRecommendation::Pursue);
});

it('entscheidet bei nicht erfüllter Schwelle mit fachlich 2,5 zwischen offen und nicht weiterverfolgen', function (InternshipTypeThresholdRule $rule, array $gradesByArea, EvaluationRecommendation $expected) {
    $result = evaluationResultWithGrades($gradesByArea, internshipType: internshipTypeWithThresholdRule($rule));

    expect($result->threshold())->toBe(EvaluationThreshold::NotMet)
        ->and($result->proposal())->toBe($expected);
})->with([
    'Azubi, fachlich genau 2,5' => [InternshipTypeThresholdRule::Apprentice, [CriterionArea::Technical->value => [3, 2]], EvaluationRecommendation::Open],
    'Azubi, fachlich 2,33' => [InternshipTypeThresholdRule::Apprentice, [CriterionArea::Technical->value => [3, 2, 2]], EvaluationRecommendation::DoNotPursue],
    'Festanstellung, fachlich 4 aber persönlich 2' => [
        InternshipTypeThresholdRule::Employment,
        [CriterionArea::Technical->value => [4, 4], CriterionArea::Personal->value => [2, 2]],
        EvaluationRecommendation::Open,
    ],
]);

it('macht keinen Vorschlag, solange die Schwelle leer ist oder entfällt', function (array $gradesByArea, InternshipType $internshipType) {
    expect(evaluationResultWithGrades($gradesByArea, internshipType: $internshipType)->proposal())->toBeNull();
})->with([
    'kein Schnitt fachlich' => fn () => [[CriterionArea::Personal->value => [4]], internshipTypeWithThresholdRule(InternshipTypeThresholdRule::Employment)],
    'Zielgruppe ohne Noten' => fn () => [[], InternshipType::factory()->withoutGrades()->create()],
]);

it('rechnet den Vorschlag der Beispielzeile aus der Excel nach', function () {
    $this->seed();
    $intern = Intern::where('last_name', 'Praktikant')->sole()->load('evaluation.scores.criterion');

    // In der Excel: Vorschlag = weiterverfolgen
    expect($intern->evaluationResult()->proposal())->toBe(EvaluationRecommendation::Pursue);
});

/*
 * Abweichung (Roadmap-Schritt 10; Aufgabe S. 3, 10 S. 5).
 */

it('ist abweichend, wenn Empfehlung und Vorschlag verschieden sind', function () {
    // Vorschlag weiterverfolgen (Azubi, fachlich 3), Empfehlung nicht weiterverfolgen
    $result = evaluationResultWithGrades(
        [CriterionArea::Technical->value => [3, 3]],
        internshipType: internshipTypeWithThresholdRule(InternshipTypeThresholdRule::Apprentice),
        recommendation: EvaluationRecommendation::DoNotPursue,
    );

    expect($result->isDeviating())->toBeTrue();
});

it('ist nicht abweichend, wenn die Empfehlung dem Vorschlag folgt', function () {
    $result = evaluationResultWithGrades(
        [CriterionArea::Technical->value => [3, 3]],
        internshipType: internshipTypeWithThresholdRule(InternshipTypeThresholdRule::Apprentice),
        recommendation: EvaluationRecommendation::Pursue,
    );

    expect($result->isDeviating())->toBeFalse();
});

it('ist nicht abweichend, solange Vorschlag oder Empfehlung fehlt', function (array $gradesByArea, ?EvaluationRecommendation $recommendation) {
    $result = evaluationResultWithGrades(
        $gradesByArea,
        internshipType: internshipTypeWithThresholdRule(InternshipTypeThresholdRule::Apprentice),
        recommendation: $recommendation,
    );

    expect($result->isDeviating())->toBeFalse();
})->with([
    'noch kein Vorschlag' => [[CriterionArea::Personal->value => [4]], EvaluationRecommendation::DoNotPursue],
    'noch keine Empfehlung' => [[CriterionArea::Technical->value => [3, 3]], null],
]);

it('ist ohne Bewertung nicht abweichend', function () {
    expect((new EvaluationResult(null, InternshipType::factory()->make()))->isDeviating())->toBeFalse();
});

it('rechnet die Abweichung der Beispielzeile aus der Excel nach', function () {
    $this->seed();
    $intern = Intern::where('last_name', 'Praktikant')->sole()->load('evaluation.scores.criterion');

    // In der Excel: Empfehlung weiterverfolgen = Vorschlag weiterverfolgen, also keine Abweichung
    expect($intern->evaluationResult()->isDeviating())->toBeFalse();
});

/*
 * Warnungen vor dem Abschließen (O26).
 */

it('warnt vor dem Abschließen nicht, wenn alles bewertet und belastbar ist', function () {
    $result = evaluationResultWithGrades([CriterionArea::Technical->value => [3, 3]]);

    expect($result->submissionWarnings(0, 15))->toBe([]);
});

it('warnt bei noch offenen Kriterien', function () {
    $result = evaluationResultWithGrades([CriterionArea::Technical->value => [3, 3]]);

    expect($result->submissionWarnings(3, 15))->toBe(['Noch 3 von 15 Kriterien offen.']);
});

it('warnt je Bereich mit zu vielen n.b., aber nicht bei Bereichen innerhalb der Grenze', function () {
    $result = evaluationResultWithGrades([
        CriterionArea::Technical->value => [3, 'n.b.', 'n.b.'],
        CriterionArea::Personal->value => ['n.b.', 'n.b.', 'n.b.', 4],
    ]);

    expect($result->submissionWarnings(0, 15))->toBe(['Nicht belastbar: 3 n.b. im Bereich Persönlich, erlaubt sind 2.']);
});

it('sammelt mehrere Warnungen, offene Kriterien zuerst', function () {
    $result = evaluationResultWithGrades(
        [CriterionArea::WorkHabits->value => ['n.b.', 'n.b.', 3]],
        internshipType: InternshipType::factory()->create(['max_not_observed_per_area' => 1]),
    );

    expect($result->submissionWarnings(2, 15))->toBe([
        'Noch 2 von 15 Kriterien offen.',
        'Nicht belastbar: 2 n.b. im Bereich Sachlich, erlaubt sind 1.',
    ]);
});

it('warnt bei Zielgruppen ohne Noten nicht wegen Belastbar?', function () {
    $result = evaluationResultWithGrades(
        [CriterionArea::Personal->value => ['n.b.', 'n.b.', 'n.b.']],
        internshipType: InternshipType::factory()->withoutGrades()->create(),
    );

    expect($result->submissionWarnings(0, 15))->toBe([]);
});

/*
 * Endgültig (O26): Erst nach dem Abschließen zeigen Matrix und Übersicht Belastbar?, Schwelle und Vorschlag.
 */

it('ist endgültig, sobald der Betreuer abgeschlossen hat', function (EvaluationStatus $status) {
    $result = new EvaluationResult(Evaluation::factory()->make(['status' => $status]), InternshipType::factory()->make());

    expect($result->isFinal())->toBeTrue();
})->with([
    'zur Prüfung' => EvaluationStatus::Submitted,
    'freigegeben' => EvaluationStatus::Approved,
]);

it('ist in Arbeit nicht endgültig', function () {
    $result = new EvaluationResult(Evaluation::factory()->make(), InternshipType::factory()->make());

    expect($result->isFinal())->toBeFalse();
});

it('ist ohne Bewertung nicht endgültig', function () {
    expect((new EvaluationResult(null, InternshipType::factory()->make()))->isFinal())->toBeFalse();
});

/**
 * Die Auswertung einer Bewertung mit den angegebenen Noten je Bereich. "n.b." heißt nicht beobachtet.
 *
 * Optional mit Eichteil, einer Zielgruppe (Standard: mit Eichteil), einem von Hand gesetzten Prüfblick
 * und der Empfehlung des Betreuers.
 *
 * @param  array<string, list<int|string>>  $gradesByArea  Bereich (gespeicherter Wert) => Noten
 * @param  array<string, bool|null>  $calibration  Felder des Eichteils, siehe calibrationAnswers()
 */
function evaluationResultWithGrades(
    array $gradesByArea,
    array $calibration = [],
    ?InternshipType $internshipType = null,
    int|string|null $calibrationOverride = null,
    ?EvaluationRecommendation $recommendation = null,
): EvaluationResult {
    $internshipType ??= InternshipType::factory()->create();
    $evaluation = Evaluation::factory()
        ->for(Intern::factory()->for($internshipType))
        ->create([...$calibration, 'recommendation' => $recommendation]);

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

/**
 * Die Auswertung einer Bewertung mit den angegebenen Tageskarten T1, T2, …
 *
 * Je Karte nur die angekreuzten Kürzel, z. B. ['self_tested_count' => 1]. Alle anderen sind 0.
 *
 * @param  list<array<string, int>>  $dailyCards
 */
function evaluationResultWithDailyCards(array $dailyCards): EvaluationResult
{
    $internshipType = InternshipType::factory()->create();
    $evaluation = Evaluation::factory()->for(Intern::factory()->for($internshipType))->create();

    foreach ($dailyCards as $index => $counts) {
        DailyCard::factory()->for($evaluation)->withoutObservations()->create([...$counts]);
    }

    return new EvaluationResult($evaluation->load('dailyCards'), $internshipType);
}

/**
 * Eine Zielgruppe mit der angegebenen Schwellenregel. Ohne Eichteil, damit kein berechneter Prüfblick mitzählt.
 */
function internshipTypeWithThresholdRule(InternshipTypeThresholdRule $rule): InternshipType
{
    return InternshipType::factory()->withoutCalibration()->create(['threshold_rule' => $rule]);
}

/**
 * Eine Bewertung mit zwei Noten im Sachlichen und der angegebenen Zahl Tageskarten:
 * Nachfragen 4 (kommt aus der Belegkarte) und Sorgfalt 2 (nicht).
 */
function evaluationResultWithObservationGrades(int $dailyCardCount): EvaluationResult
{
    $internshipType = InternshipType::factory()->create();
    $evaluation = Evaluation::factory()->for(Intern::factory()->for($internshipType))->create();

    Score::factory()->for($evaluation)
        ->for(Criterion::factory()->basedOnObservations()->state(['area' => CriterionArea::WorkHabits, 'name' => 'Nachfragen']))
        ->create(['grade' => 4]);
    Score::factory()->for($evaluation)
        ->for(Criterion::factory()->state(['area' => CriterionArea::WorkHabits, 'name' => 'Sorgfalt']))
        ->create(['grade' => 2]);
    DailyCard::factory()->for($evaluation)->count($dailyCardCount)->create();

    return new EvaluationResult($evaluation->load('scores.criterion', 'dailyCards'), $internshipType);
}

/**
 * Eine Bewertung mit Tages- und Wochenkarten, je Karte die gesetzten Kürzel, alle übrigen 0.
 * Die Wochenkarten bekommen die Wochen W3, W4, … in der Reihenfolge der Liste.
 *
 * @param  list<array<string, int>>  $dailyCards
 * @param  list<array<string, int>>  $weeklyCards
 */
function evaluationResultWithCards(array $dailyCards, array $weeklyCards, ?InternshipType $internshipType = null): EvaluationResult
{
    $internshipType ??= InternshipType::factory()->create();
    $evaluation = Evaluation::factory()->for(Intern::factory()->for($internshipType))->create();

    foreach ($dailyCards as $counts) {
        DailyCard::factory()->for($evaluation)->withoutObservations()->create($counts);
    }

    foreach ($weeklyCards as $index => $counts) {
        WeeklyCard::factory()->for($evaluation)->withoutObservations()->create(['week' => WeeklyCard::FIRST_WEEK + $index, ...$counts]);
    }

    return new EvaluationResult($evaluation->load('scores.criterion', 'dailyCards', 'weeklyCards'), $internshipType);
}
