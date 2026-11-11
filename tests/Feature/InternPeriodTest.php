<?php

use App\Models\Department;
use App\Models\Intern;
use App\Models\InternshipType;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;

/*
 * Zeitraum beim Anlegen eines Praktikanten (Konzept, Kapitel 5, Zeitraum).
 * "von" und "bis" werden bei allen Zielgruppen eingetragen (O38). "bis" liegt frühestens am Tag "von"
 * und höchstens sechs Monate danach. Die Dauer in Wochen wird daraus nur berechnet (Intern::weeks).
 * Manche Zielgruppen haben eine Mindestdauer (min_weeks), das Praxissemester 9 Wochen. Der Test dazu ist noch todo.
 * "von" liegt zwischen dem 01.01.2000 und einem Jahr ab heute (O36).
 */

// "ein Jahr ab heute" hängt am heutigen Tag, deshalb ist heute in allen Tests Montag, 02.11.2026.
beforeEach(function () {
    $this->travelTo('2026-11-02');
});

it('speichert von und bis so, wie sie eingetragen sind', function (string $endDate) {
    storeInternStartingMonday(InternshipType::factory()->create(), ['end_date' => $endDate])->assertSessionHasNoErrors();

    expect(Intern::sole())
        ->start_date->toDateString()->toBe('2026-11-02')
        ->end_date->toDateString()->toBe($endDate);
})->with([
    'nur ein Tag' => '2026-11-02',
    'zwei Wochen bis Freitag' => '2026-11-13',
    'genau sechs Monate' => '2027-05-01',
]);

it('lehnt ein fehlendes, ungültiges, zu frühes oder zu spätes bis ab', function (string $endDate, string $message) {
    storeInternStartingMonday(InternshipType::factory()->create(), ['end_date' => $endDate])
        ->assertSessionHasErrors(['end_date' => $message]);

    expect(Intern::count())->toBe(0);
})->with([
    'fehlt' => ['', 'Bitte das Enddatum eingeben.'],
    'vor dem Startdatum' => ['2026-11-01', 'Das Enddatum darf nicht vor dem Startdatum liegen.'],
    'kein Datum' => ['2027-13-01', 'Bitte ein gültiges Enddatum eingeben.'],
    'einen Tag nach sechs Monaten' => ['2027-05-02', 'Ein Praktikum dauert höchstens sechs Monate (spätestens 01.05.2027).'],
]);

it('lässt die sechs Monate bei allen Zielgruppen gleich gelten', function (InternshipType $internshipType) {
    storeInternStartingMonday($internshipType, ['end_date' => '2027-05-02'])
        ->assertSessionHasErrors(['end_date' => 'Ein Praktikum dauert höchstens sechs Monate (spätestens 01.05.2027).']);
})->with([
    'wie Festanstellung' => fn () => InternshipType::factory()->create(),
    'wie Praxissemester' => fn () => InternshipType::factory()->withReviewFindings()->create(),
    'ohne Noten' => fn () => InternshipType::factory()->withoutGrades()->create(),
]);

it('verlangt bei Zielgruppen mit Mindestdauer so viele volle Wochen', function (string $endDate, ?string $message) {
    // wie das Praxissemester: mindestens 9 Wochen (10, S. 7). Ab Montag, 02.11. also bis frühestens Sonntag, 03.01.2027
    $response = storeInternStartingMonday(InternshipType::factory()->withReviewFindings()->create(), ['end_date' => $endDate]);

    if ($message === null) {
        $response->assertSessionHasNoErrors();
    } else {
        $response->assertSessionHasErrors(['end_date' => $message]);
        expect(Intern::count())->toBe(0);
    }
})->with([
    'einen Tag zu kurz' => ['2027-01-02', 'Diese Zielgruppe verlangt mindestens 9 Wochen, also bis frühestens 03.01.2027.'],
    'genau 9 Wochen' => ['2027-01-03', null],
    'länger' => ['2027-02-26', null],
])->todo();

it('hat bei Zielgruppen ohne Mindestdauer keine Untergrenze', function () {
    storeInternStartingMonday(InternshipType::factory()->create(), ['end_date' => '2026-11-02'])->assertSessionHasNoErrors();
});

it('zählt die sechs Monate auch am Monatsende richtig', function () {
    // 31.08. + 6 Monate wäre der 31.02., den es nicht gibt. Ohne NoOverflow liefe Carbon in den März (03.03.),
    // so bleibt es beim 28.02., und einen Tag davor ist das späteste Ende.
    storeInternStartingMonday(InternshipType::factory()->create(), ['start_date' => '2026-08-31', 'end_date' => '2027-02-28'])
        ->assertSessionHasErrors(['end_date' => 'Ein Praktikum dauert höchstens sechs Monate (spätestens 27.02.2027).']);
});

it('nimmt ein Startdatum bis genau ein Jahr ab heute an', function (string $startDate) {
    $endDate = Carbon::parse($startDate)->addWeeks(2)->subDay()->toDateString();

    storeInternStartingMonday(InternshipType::factory()->create(), ['start_date' => $startDate, 'end_date' => $endDate])
        ->assertSessionHasNoErrors();
})->with([
    'am 01.01.2000' => '2000-01-01',
    'genau ein Jahr ab heute' => '2027-11-02',
]);

it('lehnt ein ungültiges oder unsinnig weit entferntes Startdatum ab', function (string $startDate, string $message) {
    storeInternStartingMonday(InternshipType::factory()->create(), ['start_date' => $startDate])
        ->assertSessionHasErrors(['start_date' => $message]);

    expect(Intern::count())->toBe(0);
})->with([
    'Jahr 9999, das Ende läge im Jahr 10000' => ['9999-12-31', 'Ein Praktikum kann höchstens ein Jahr im Voraus angelegt werden.'],
    'einen Tag mehr als ein Jahr voraus' => ['2027-11-03', 'Ein Praktikum kann höchstens ein Jahr im Voraus angelegt werden.'],
    'fünfstelliges Jahr, früher still 2006' => ['20026-11-02', 'Bitte ein gültiges Startdatum eingeben.'],
    'kein echter Tag' => ['2026-02-30', 'Bitte ein gültiges Startdatum eingeben.'],
    'Text statt Datum, die Sechs-Monats-Prüfung darf daran nicht scheitern' => ['morgen', 'Bitte ein gültiges Startdatum eingeben.'],
    'vor 2000' => ['1999-12-31', 'Das Startdatum darf nicht vor dem 01.01.2000 liegen.'],
]);

/**
 * Legt als Abteilungsleiter einen Praktikanten an, der am Montag, 02.11.2026 beginnt und zwei Wochen bis Freitag, 13.11. dauert.
 *
 * @param  array<string, mixed>  $input
 */
function storeInternStartingMonday(InternshipType $internshipType, array $input = []): TestResponse
{
    $department = Department::factory()->create();

    return test()->actingAs($department->head)->post(route('interns.store'), [
        'first_name' => 'Paula',
        'last_name' => 'Beispiel',
        'internship_type_id' => $internshipType->id,
        'start_date' => '2026-11-02',
        'end_date' => '2026-11-13',
        'mentor_id' => User::factory()->for($department)->create()->id,
        ...$input,
    ]);
}
