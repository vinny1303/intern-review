<?php

use App\Enums\CriterionArea;
use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationStatus;
use App\Enums\EvaluationThreshold;
use App\Enums\InternshipTypeThresholdRule;
use App\Models\Criterion;
use App\Models\DailyCard;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\InternshipType;
use App\Models\Score;
use App\Models\User;
use App\Models\WeeklyCard;
use Illuminate\Testing\TestResponse;

/*
 * Kopfdaten bearbeiten (F2): nur der Leiter der Abteilung, nur solange die Bewertung in Arbeit ist (O7).
 * Ändert sich der Zeitraum, müssen die vorhandenen Tages- und Wochenkarten noch passen (O38).
 */

beforeEach(function () {
    $this->travelTo('2026-11-02');
    $this->department = Department::factory()->create();
    $this->head = $this->department->head;
    $this->mentor = User::factory()->for($this->department)->create();
    // Montag, 02.11. bis Sonntag, 15.11.2026: 2 Wochen
    $this->intern = Intern::factory()
        ->for($this->mentor, 'mentor')
        ->for(InternshipType::factory())
        ->create(['first_name' => 'Anna', 'last_name' => 'Beispiel', 'start_date' => '2026-11-02', 'end_date' => '2026-11-15']);
});

// --- Wer darf bearbeiten? (InternPolicy::update) ---

it('lässt den Leiter bearbeiten, solange die Bewertung in Arbeit ist', function (?EvaluationStatus $status) {
    if ($status !== null) {
        Evaluation::factory()->for($this->intern)->create(['status' => $status]);
    }

    expect($this->head->can('update', $this->intern->fresh()))->toBeTrue();
})->with([
    'noch keine Bewertung' => null,
    'in Arbeit' => EvaluationStatus::InProgress,
]);

it('sperrt den Praktikanten, sobald die Bewertung abgeschlossen ist', function (EvaluationStatus $status) {
    Evaluation::factory()->for($this->intern)->create(['status' => $status]);

    expect($this->head->can('update', $this->intern->fresh()))->toBeFalse();
})->with([
    'zur Prüfung' => EvaluationStatus::Submitted,
    'freigegeben' => EvaluationStatus::Approved,
]);

it('lässt weder den Betreuer noch einen fremden Leiter bearbeiten', function () {
    expect($this->mentor->can('update', $this->intern))->toBeFalse()
        ->and(Department::factory()->create()->head->can('update', $this->intern))->toBeFalse();
});

// --- Seiten ---

it('zeigt dem Leiter in den Kopfdaten einen Link zum Bearbeiten', function () {
    $this->actingAs($this->head)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSee(route('interns.edit', $this->intern));
});

it('zeigt dem Betreuer keinen Link zum Bearbeiten', function () {
    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertOk()
        ->assertDontSee(route('interns.edit', $this->intern));
});

it('zeigt das Formular mit den bisherigen Werten', function () {
    $this->actingAs($this->head)
        ->get(route('interns.edit', $this->intern))
        ->assertOk()
        ->assertSee('value="Anna"', false)
        ->assertSee('value="2026-11-02"', false);
});

// --- Speichern (InternController::update) ---

it('speichert die geänderten Kopfdaten', function () {
    updateIntern($this->head, $this->intern, ['first_name' => 'Anne', 'tool' => 'PHP'])
        ->assertRedirect(route('interns.evaluation.show', $this->intern))
        ->assertSessionHas('status', 'Kopfdaten gespeichert.');

    expect($this->intern->fresh())
        ->first_name->toBe('Anne')
        ->tool->toBe('PHP');
});

it('speichert einen geänderten Zeitraum, die Dauer ergibt sich daraus', function (array $changes, string $expectedStartDate, string $expectedEndDate, string $expectedDuration) {
    updateIntern($this->head, $this->intern, $changes)->assertSessionHasNoErrors();

    expect($this->intern->fresh())
        ->start_date->toDateString()->toBe($expectedStartDate)
        ->end_date->toDateString()->toBe($expectedEndDate)
        ->durationLabel()->toBe($expectedDuration);
})->with([
    'früheres Ende' => [['end_date' => '2026-11-08'], '2026-11-02', '2026-11-08', '1 Woche'],
    'ganz verschoben' => [['start_date' => '2026-11-09', 'end_date' => '2026-11-22'], '2026-11-09', '2026-11-22', '2 Wochen'],
    'länger, endet mitten in der Woche' => [['end_date' => '2026-12-16'], '2026-11-02', '2026-12-16', '7 Wochen'],
]);

it('sagt bei einer Zielgruppe ohne Noten, dass die eingetragenen Noten nicht mehr zählen', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    Score::factory()->for($evaluation)->for(Criterion::factory())->create(['grade' => 3]);

    updateIntern($this->head, $this->intern, ['internship_type_id' => InternshipType::factory()->withoutGrades()->create()->id])
        ->assertSessionHas('status', 'Kopfdaten gespeichert. Diese Zielgruppe hat keine Noten, die eingetragenen Einzelnoten zählen nicht mehr.');

    // gelöscht wird nichts, falls die Zielgruppe zurückgeändert wird
    expect($evaluation->scores()->count())->toBe(1);
});

it('rechnet nach dem Wechsel der Zielgruppe mit deren Schwellenregel', function () {
    // überall 3: nach der Festanstellungs-Regel zu wenig (fachlich unter 3,5, keine 4), nach der Azubi-Regel genug (ab 3)
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    foreach ([CriterionArea::Technical, CriterionArea::Technical, CriterionArea::Personal] as $area) {
        Score::factory()->for($evaluation)->for(Criterion::factory()->state(['area' => $area]))->create(['grade' => 3]);
    }

    expect($this->intern->evaluationResult())
        ->threshold()->toBe(EvaluationThreshold::NotMet)
        ->proposal()->toBe(EvaluationRecommendation::Open);

    $apprentice = InternshipType::factory()->create(['threshold_rule' => InternshipTypeThresholdRule::Apprentice]);
    updateIntern($this->head, $this->intern, ['internship_type_id' => $apprentice->id])->assertSessionHasNoErrors();

    expect($this->intern->fresh()->evaluationResult())
        ->threshold()->toBe(EvaluationThreshold::Met)
        ->proposal()->toBe(EvaluationRecommendation::Pursue);
});

it('lehnt den Wechsel zu einer Zielgruppe ab, für die der Zeitraum zu kurz ist', function () {
    // 2 Wochen, das Praxissemester verlangt 9 (10, S. 7)
    updateIntern($this->head, $this->intern, ['internship_type_id' => InternshipType::factory()->withReviewFindings()->create()->id])
        ->assertSessionHasErrors(['end_date' => 'Diese Zielgruppe verlangt mindestens 9 Wochen, also bis frühestens 03.01.2027.']);
})->todo();

it('speichert nichts, sobald die Bewertung abgeschlossen ist', function () {
    Evaluation::factory()->for($this->intern)->create(['status' => EvaluationStatus::Submitted]);

    updateIntern($this->head, $this->intern->fresh(), ['first_name' => 'Anne'])->assertForbidden();

    expect($this->intern->fresh()->first_name)->toBe('Anna');
});

// --- Vorhandene Tages- und Wochenkarten (UpdateInternRequest, O38) ---

it('lehnt einen Zeitraum ab, außerhalb dessen schon Tageskarten liegen', function (array $changes, string $message) {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    DailyCard::factory()->for($evaluation)->create(['observed_on' => '2026-11-02']);
    DailyCard::factory()->for($evaluation)->create(['observed_on' => '2026-11-10']);

    updateIntern($this->head, $this->intern, $changes)->assertSessionHasErrors(['daily_cards' => $message]);

    expect($this->intern->fresh()->start_date->toDateString())->toBe('2026-11-02');
})->with([
    'späterer Beginn' => [
        ['start_date' => '2026-11-03'],
        'Die Tageskarte T1 (02.11.2026) läge nicht mehr in Woche 1 oder 2 des neuen Zeitraums. Der Betreuer muss sie zuerst auf der Seite Belegkarte ändern oder löschen.',
    ],
    'früheres Ende' => [
        ['end_date' => '2026-11-08'],
        'Die Tageskarte T2 (10.11.2026) läge nicht mehr in Woche 1 oder 2 des neuen Zeitraums. Der Betreuer muss sie zuerst auf der Seite Belegkarte ändern oder löschen.',
    ],
    'Karte rutscht in Woche 3' => [
        // früher begonnen und damit 3 Wochen: der 10.11. liegt dann in Woche 3, dort gilt die Wochenkarte
        ['start_date' => '2026-10-26'],
        'Die Tageskarte T2 (10.11.2026) läge nicht mehr in Woche 1 oder 2 des neuen Zeitraums. Der Betreuer muss sie zuerst auf der Seite Belegkarte ändern oder löschen.',
    ],
    'ganz verschoben' => [
        ['start_date' => '2026-11-16', 'end_date' => '2026-11-29'],
        'Die Tageskarten T1 (02.11.2026) und T2 (10.11.2026) lägen nicht mehr in Woche 1 oder 2 des neuen Zeitraums. Der Betreuer muss sie zuerst auf der Seite Belegkarte ändern oder löschen.',
    ],
]);

it('lehnt eine kürzere Dauer ab, wenn es schon mehr Tageskarten gibt, als sie erlaubt', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    foreach (['2026-11-02', '2026-11-03', '2026-11-04', '2026-11-05', '2026-11-06', '2026-11-07'] as $index => $date) {
        DailyCard::factory()->for($evaluation)->create(['observed_on' => $date]);
    }

    updateIntern($this->head, $this->intern, ['end_date' => '2026-11-08'])
        ->assertSessionHasErrors(['daily_cards' => 'Es gibt schon 6 Tageskarten, bei 1 Woche sind höchstens 5 möglich. Der Betreuer muss zuerst welche auf der Seite Belegkarte löschen.']);
});

it('lehnt ein früheres Ende ab, wenn es Wochenkarten für Wochen gibt, die dann wegfallen', function () {
    // 9 Wochen, bis Sonntag, 03.01.2027
    $this->intern->update(['end_date' => '2027-01-03']);
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    WeeklyCard::factory()->for($evaluation)->create(['week' => 3]);
    WeeklyCard::factory()->for($evaluation)->create(['week' => 5]);

    updateIntern($this->head, $this->intern->fresh(), ['end_date' => '2026-11-22'])
        ->assertSessionHasErrors(['weekly_cards' => 'Die Wochenkarte W5 gäbe es bei 3 Wochen nicht mehr. Der Betreuer muss sie zuerst auf der Seite Belegkarte löschen.']);
});

it('behält die Wochenkarte der letzten Woche, auch wenn das Ende mitten in diese Woche rückt', function () {
    $this->intern->update(['end_date' => '2027-01-03']);
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    WeeklyCard::factory()->for($evaluation)->create(['week' => 9]);

    // W9 beginnt am Montag, 28.12. Endet das Praktikum am Mittwoch, 30.12., ist W9 angefangen und zählt mit.
    updateIntern($this->head, $this->intern->fresh(), ['end_date' => '2026-12-30'])->assertSessionHasNoErrors();
});

it('lässt den Zeitraum ändern, wenn alle Tageskarten darin bleiben', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    DailyCard::factory()->for($evaluation)->create(['observed_on' => '2026-11-04']);

    updateIntern($this->head, $this->intern, ['start_date' => '2026-11-04'])->assertSessionHasNoErrors();
});

/**
 * Schickt das Formular "Kopfdaten bearbeiten" ab: die bisherigen Werte, einzelne geändert.
 *
 * @param  array<string, mixed>  $changes
 */
function updateIntern(User $user, Intern $intern, array $changes = []): TestResponse
{
    return test()->actingAs($user)->put(route('interns.update', $intern), [
        'first_name' => $intern->first_name,
        'last_name' => $intern->last_name,
        'internship_type_id' => $intern->internship_type_id,
        'start_date' => $intern->start_date->toDateString(),
        'end_date' => $intern->end_date->toDateString(),
        'mentor_id' => $intern->mentor_id,
        'tasks' => $intern->tasks,
        'tool' => $intern->tool,
        ...$changes,
    ]);
}
