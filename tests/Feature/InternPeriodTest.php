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
 * (Praxissemester) wird "bis" eingetragen, und dann frühestens an diesem Tag.
 */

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
]);

it('lehnt beim Praxissemester ein fehlendes oder zu frühes bis ab', function (string $endDate, string $message) {
    storeInternStartingMonday(InternshipType::factory()->requiringEndDate()->create(), 9, ['end_date' => $endDate])
        ->assertSessionHasErrors(['end_date' => $message]);

    expect(Intern::count())->toBe(0);
})->with([
    'fehlt' => ['', 'Bitte das Enddatum eingeben.'],
    'vor dem Startdatum' => ['2026-11-01', 'Das Enddatum darf nicht vor dem Startdatum liegen.'],
    'einen Tag vor dem Ende der Dauer' => ['2027-01-02', 'Das Enddatum darf nicht vor dem Ende der Dauer liegen (frühestens 03.01.2027).'],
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
