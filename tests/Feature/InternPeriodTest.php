<?php

use App\Models\Department;
use App\Models\Intern;
use App\Models\InternshipDuration;
use App\Models\InternshipType;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/*
 * Zeitraum beim Anlegen eines Praktikanten (Konzept, Kapitel 5, Zeitraum).
 * "bis" wird aus von + Dauer − 1 Tag berechnet. Nur bei Zielgruppen mit eigenem Enddatum
 * (Praxissemester) wird "bis" eingetragen, und dann frühestens an diesem Tag, höchstens sechs Monate nach "von".
 * "von" liegt zwischen dem 01.01.2000 und einem Jahr ab heute (O36).
 */

// "ein Jahr ab heute" hängt am heutigen Tag, deshalb ist heute in allen Tests Montag, 02.11.2026.
beforeEach(function () {
    $this->travelTo('2026-11-02');
});

it('berechnet bis aus von + Dauer − 1 Tag', function (int $weeks, string $expectedEndDate) {
    storeInternStartingMonday(InternshipType::factory()->create(), $weeks)->assertSessionHasNoErrors();

    expect(Intern::sole()->end_date->toDateString())->toBe($expectedEndDate);
})->with([
    '1 Woche' => [1, '2026-11-08'],
    '2 Wochen' => [2, '2026-11-15'],
    '9 Wochen' => [9, '2027-01-03'],
]);

it('ignoriert ein mitgeschicktes bis, wenn die Zielgruppe keins einträgt', function () {
    storeInternStartingMonday(InternshipType::factory()->create(), 2, ['end_date' => '2026-12-31'])
        ->assertSessionHasNoErrors();

    expect(Intern::sole()->end_date->toDateString())->toBe('2026-11-15');
});

it('übernimmt beim Praxissemester das eingetragene bis', function (string $endDate) {
    storeInternStartingMonday(InternshipType::factory()->requiringEndDate()->create(), 9, ['end_date' => $endDate])
        ->assertSessionHasNoErrors();

    expect(Intern::sole()->end_date->toDateString())->toBe($endDate);
})->with([
    'genau am Ende der Dauer' => '2027-01-03',
    'später, weil das Praxissemester länger läuft' => '2027-02-15',
    'genau sechs Monate' => '2027-05-01',
]);

it('lehnt beim Praxissemester ein fehlendes, ungültiges, zu frühes oder zu spätes bis ab', function (string $endDate, string $message) {
    storeInternStartingMonday(InternshipType::factory()->requiringEndDate()->create(), 9, ['end_date' => $endDate])
        ->assertSessionHasErrors(['end_date' => $message]);

    expect(Intern::count())->toBe(0);
})->with([
    'fehlt' => ['', 'Bitte das Enddatum eingeben.'],
    'vor dem Startdatum' => ['2026-11-01', 'Das Enddatum darf nicht vor dem Startdatum liegen.'],
    'einen Tag vor dem Ende der Dauer' => ['2027-01-02', 'Das Enddatum darf nicht vor dem Ende der Dauer liegen (frühestens 03.01.2027).'],
    'kein Datum' => ['2027-13-01', 'Bitte ein gültiges Enddatum eingeben.'],
    'einen Tag nach sechs Monaten' => ['2027-05-02', 'Ein Praktikum dauert höchstens sechs Monate (spätestens 01.05.2027).'],
]);

it('zählt die sechs Monate auch am Monatsende richtig', function () {
    // 31.08. + 6 Monate wäre der 31.02., den es nicht gibt. Ohne NoOverflow liefe Carbon in den März (03.03.),
    // so bleibt es beim 28.02., und einen Tag davor ist das späteste Ende.
    storeInternStartingMonday(InternshipType::factory()->requiringEndDate()->create(), 9, ['start_date' => '2026-08-31', 'end_date' => '2027-02-28'])
        ->assertSessionHasErrors(['end_date' => 'Ein Praktikum dauert höchstens sechs Monate (spätestens 27.02.2027).']);
});

it('nimmt ein Startdatum bis genau ein Jahr ab heute an', function (string $startDate) {
    storeInternStartingMonday(InternshipType::factory()->create(), 2, ['start_date' => $startDate])->assertSessionHasNoErrors();
})->with([
    'am 01.01.2000' => '2000-01-01',
    'genau ein Jahr ab heute' => '2027-11-02',
]);

it('lehnt ein ungültiges oder unsinnig weit entferntes Startdatum ab', function (string $startDate, string $message) {
    storeInternStartingMonday(InternshipType::factory()->create(), 2, ['start_date' => $startDate])
        ->assertSessionHasErrors(['start_date' => $message]);

    expect(Intern::count())->toBe(0);
})->with([
    'Jahr 9999, das Ende läge im Jahr 10000' => ['9999-12-31', 'Ein Praktikum kann höchstens ein Jahr im Voraus angelegt werden.'],
    'einen Tag mehr als ein Jahr voraus' => ['2027-11-03', 'Ein Praktikum kann höchstens ein Jahr im Voraus angelegt werden.'],
    'fünfstelliges Jahr, früher still 2006' => ['20026-11-02', 'Bitte ein gültiges Startdatum eingeben.'],
    'kein echter Tag' => ['2026-02-30', 'Bitte ein gültiges Startdatum eingeben.'],
    'vor 2000' => ['1999-12-31', 'Das Startdatum darf nicht vor dem 01.01.2000 liegen.'],
]);

/**
 * Legt als Abteilungsleiter einen Praktikanten an, der am Montag, 02.11.2026 beginnt.
 *
 * @param  array<string, mixed>  $input
 */
function storeInternStartingMonday(InternshipType $internshipType, int $weeks, array $input = []): TestResponse
{
    $department = Department::factory()->create();

    return test()->actingAs($department->head)->post(route('interns.store'), [
        'first_name' => 'Paula',
        'last_name' => 'Beispiel',
        'internship_type_id' => $internshipType->id,
        'start_date' => '2026-11-02',
        'internship_duration_id' => InternshipDuration::factory()->create(['weeks' => $weeks])->id,
        'mentor_id' => User::factory()->for($department)->create()->id,
        ...$input,
    ]);
}
