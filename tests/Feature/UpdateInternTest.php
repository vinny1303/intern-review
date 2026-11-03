<?php

use App\Enums\EvaluationStatus;
use App\Models\Criterion;
use App\Models\DailyCard;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\InternshipDuration;
use App\Models\InternshipType;
use App\Models\Score;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/*
 * Kopfdaten bearbeiten (F2): nur der Leiter der Abteilung, nur solange die Bewertung in Arbeit ist (O7).
 * Ändern sich Zeitraum oder Dauer, müssen die vorhandenen Tageskarten noch passen.
 * Noch als todo markiert, was InternPolicy::update oder InternController::update braucht: Sind beide fertig, ->todo() entfernen.
 */

beforeEach(function () {
    $this->travelTo('2026-11-02');
    $this->department = Department::factory()->create();
    $this->head = $this->department->head;
    $this->mentor = User::factory()->for($this->department)->create();
    $this->oneWeek = InternshipDuration::factory()->create(['weeks' => 1]);
    $this->twoWeeks = InternshipDuration::factory()->create(['weeks' => 2]);
    // Montag, 02.11. bis Sonntag, 15.11.2026
    $this->intern = Intern::factory()
        ->for($this->mentor, 'mentor')
        ->for($this->twoWeeks)
        ->for(InternshipType::factory())
        ->create(['first_name' => 'Anna', 'last_name' => 'Beispiel', 'start_date' => '2026-11-02']);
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
])->todo();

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
})->todo();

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
})->todo();

// --- Speichern (InternController::update) ---

it('speichert die geänderten Kopfdaten', function () {
    updateIntern($this->head, $this->intern, ['first_name' => 'Anne', 'tool' => 'PHP'])
        ->assertRedirect(route('interns.evaluation.show', $this->intern))
        ->assertSessionHas('status', 'Kopfdaten gespeichert.');

    expect($this->intern->fresh())
        ->first_name->toBe('Anne')
        ->tool->toBe('PHP');
})->todo();

it('rechnet bis neu aus, wenn sich von oder Dauer ändern', function (array $changes, string $expectedEndDate) {
    updateIntern($this->head, $this->intern, $changes)->assertSessionHasNoErrors();

    expect($this->intern->fresh()->end_date->toDateString())->toBe($expectedEndDate);
})->with([
    'kürzere Dauer' => [fn () => ['internship_duration_id' => $this->oneWeek->id], '2026-11-08'],
    'späterer Beginn' => [['start_date' => '2026-11-09'], '2026-11-22'],
])->todo();

it('übernimmt beim Wechsel zum Praxissemester das eingetragene bis', function () {
    updateIntern($this->head, $this->intern, [
        'internship_type_id' => InternshipType::factory()->requiringEndDate()->create()->id,
        'end_date' => '2026-12-20',
    ])->assertSessionHasNoErrors();

    expect($this->intern->fresh()->end_date->toDateString())->toBe('2026-12-20');
})->todo();

it('sagt bei einer Zielgruppe ohne Noten, dass die eingetragenen Noten nicht mehr zählen', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    Score::factory()->for($evaluation)->for(Criterion::factory())->create(['grade' => 3]);

    updateIntern($this->head, $this->intern, ['internship_type_id' => InternshipType::factory()->withoutGrades()->create()->id])
        ->assertSessionHas('status', 'Kopfdaten gespeichert. Diese Zielgruppe hat keine Noten, die eingetragenen Einzelnoten zählen nicht mehr.');

    // gelöscht wird nichts, falls die Zielgruppe zurückgeändert wird
    expect($evaluation->scores()->count())->toBe(1);
})->todo();

it('speichert nichts, sobald die Bewertung abgeschlossen ist', function () {
    Evaluation::factory()->for($this->intern)->create(['status' => EvaluationStatus::Submitted]);

    updateIntern($this->head, $this->intern->fresh(), ['first_name' => 'Anne'])->assertForbidden();

    expect($this->intern->fresh()->first_name)->toBe('Anna');
});

// --- Vorhandene Tageskarten (UpdateInternRequest) ---

it('lehnt einen Zeitraum ab, außerhalb dessen schon Tageskarten liegen', function (array $changes, string $message) {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    DailyCard::factory()->for($evaluation)->create(['day_number' => 1, 'observed_on' => '2026-11-02']);
    DailyCard::factory()->for($evaluation)->create(['day_number' => 2, 'observed_on' => '2026-11-10']);

    updateIntern($this->head, $this->intern, $changes)->assertSessionHasErrors(['daily_cards' => $message]);

    expect($this->intern->fresh()->start_date->toDateString())->toBe('2026-11-02');
})->with([
    'späterer Beginn' => [
        ['start_date' => '2026-11-03'],
        'Die Tageskarte T1 (02.11.2026) läge außerhalb des neuen Zeitraums. Der Betreuer muss sie zuerst auf der Seite Belegkarte ändern oder löschen.',
    ],
    'früheres Ende' => [
        fn () => ['internship_duration_id' => $this->oneWeek->id],
        'Die Tageskarte T2 (10.11.2026) läge außerhalb des neuen Zeitraums. Der Betreuer muss sie zuerst auf der Seite Belegkarte ändern oder löschen.',
    ],
    'ganz verschoben' => [
        ['start_date' => '2026-11-16'],
        'Die Tageskarten T1 (02.11.2026) und T2 (10.11.2026) lägen außerhalb des neuen Zeitraums. Der Betreuer muss sie zuerst auf der Seite Belegkarte ändern oder löschen.',
    ],
])->todo();

it('lehnt eine kürzere Dauer ab, wenn es schon mehr Tageskarten gibt, als sie erlaubt', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    foreach (['2026-11-02', '2026-11-03', '2026-11-04', '2026-11-05', '2026-11-06', '2026-11-07'] as $index => $date) {
        DailyCard::factory()->for($evaluation)->create(['day_number' => $index + 1, 'observed_on' => $date]);
    }

    updateIntern($this->head, $this->intern, ['internship_duration_id' => $this->oneWeek->id])
        ->assertSessionHasErrors(['daily_cards' => 'Es gibt schon 6 Tageskarten, bei 1 Woche sind höchstens 5 möglich. Der Betreuer muss zuerst welche auf der Seite Belegkarte löschen.']);
})->todo();

it('lässt den Zeitraum ändern, wenn alle Tageskarten darin bleiben', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    DailyCard::factory()->for($evaluation)->create(['day_number' => 1, 'observed_on' => '2026-11-04']);

    updateIntern($this->head, $this->intern, ['start_date' => '2026-11-04'])->assertSessionHasNoErrors();
})->todo();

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
        'internship_duration_id' => $intern->internship_duration_id,
        'mentor_id' => $intern->mentor_id,
        'tasks' => $intern->tasks,
        'tool' => $intern->tool,
        ...$changes,
    ]);
}
