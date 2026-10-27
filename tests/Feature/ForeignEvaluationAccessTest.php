<?php

use App\Models\Department;
use App\Models\Intern;
use App\Models\User;

/*
 * Härtefall aus der Aufgabe: Ein zweiter Testnutzer versucht, einen fremden Bogen zu öffnen.
 * Hier ist es ein zweiter Betreuer aus derselben Abteilung, also der knappste Fall.
 * Die Policy muss ihn abweisen, auch wenn er die Adresse direkt eintippt.
 */

beforeEach(function () {
    $department = Department::factory()->create();

    $this->intern = Intern::factory()->for(User::factory()->for($department), 'mentor')->create();
    $this->otherMentor = User::factory()->for($department)->create();
});

it('lässt einen zweiten Betreuer keine Seite eines fremden Bogens öffnen', function (string $routeName) {
    $this->actingAs($this->otherMentor)
        ->get(route($routeName, $this->intern))
        ->assertForbidden();
})->with([
    'Übersicht' => 'interns.evaluation.show',
    'Eichteil' => 'interns.evaluation.calibration',
    'Belegkarte' => 'interns.evaluation.observations',
    'Einzelnoten' => 'interns.evaluation.scores',
    'Entscheidung' => 'interns.evaluation.decision',
    'Neue Tageskarte' => 'interns.evaluation.daily-cards.create',
]);

it('lässt einen zweiten Betreuer in einem fremden Bogen nichts speichern', function () {
    $this->actingAs($this->otherMentor)
        ->put(route('interns.evaluation.decision.update', $this->intern), ['recommendation' => 'pursue'])
        ->assertForbidden();

    expect($this->intern->evaluation()->exists())->toBeFalse();
});

it('zeigt einem zweiten Betreuer den fremden Praktikanten nicht in seiner Übersicht', function () {
    $this->actingAs($this->otherMentor)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee($this->intern->full_name);
});
