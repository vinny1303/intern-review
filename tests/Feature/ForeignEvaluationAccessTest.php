<?php

use App\Models\DailyCard;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\User;
use App\Models\WeeklyCard;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;

/*
 * Härtefall aus der Aufgabe: Ein zweiter Testnutzer versucht, einen fremden Bogen zu öffnen.
 * Hier ist es ein zweiter Betreuer aus derselben Abteilung, also der knappste Fall.
 * Die Policy muss ihn abweisen, auch wenn er die Adresse direkt eintippt.
 */

beforeEach(function () {
    $department = Department::factory()->create();

    $this->intern = Intern::factory()->for(User::factory()->for($department), 'mentor')->create();
    $this->otherMentor = User::factory()->for($department)->create();
    $this->foreignHead = Department::factory()->create()->head;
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

it('weist an jeder Adresse des Bogens ab, wer nicht dazugehört', function (string $method, string $routeName, string $user) {
    $this->actingAs($this->{$user})
        ->call($method, evaluationAddress($routeName, $this->intern))
        ->assertForbidden();
})->with(evaluationAddresses())->with([
    'zweiter Betreuer derselben Abteilung' => 'otherMentor',
    'Leiter einer fremden Abteilung' => 'foreignHead',
]);

it('schickt Gäste an jeder Adresse des Bogens zur Anmeldung', function (string $method, string $routeName) {
    $this->call($method, evaluationAddress($routeName, $this->intern))
        ->assertRedirect(route('login'));
})->with(evaluationAddresses());

it('prüft wirklich jede Adresse, zu der ein Praktikant gehört', function () {
    // Kommt eine neue Seite zum Bogen dazu, wird dieser Test rot, bis sie in evaluationAddresses() steht.
    $routesWithIntern = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => in_array('intern', $route->parameterNames()))
        ->map(fn ($route) => $route->methods()[0].' '.$route->getName());

    $testedAddresses = collect(evaluationAddresses())->map(fn (array $address) => implode(' ', $address));

    expect($routesWithIntern->sort()->values()->all())->toBe($testedAddresses->sort()->values()->all());
});

/**
 * Alle Adressen eines Bogens: Methode und Name der Route.
 *
 * @return array<string, array{string, string}>
 */
function evaluationAddresses(): array
{
    return [
        'Kopfdaten bearbeiten' => ['GET', 'interns.edit'],
        'Kopfdaten speichern' => ['PUT', 'interns.update'],
        'Übersicht' => ['GET', 'interns.evaluation.show'],
        'Eichteil' => ['GET', 'interns.evaluation.calibration'],
        'Eichteil speichern' => ['PUT', 'interns.evaluation.calibration.update'],
        'Belegkarte' => ['GET', 'interns.evaluation.observations'],
        'Einzelnoten' => ['GET', 'interns.evaluation.scores'],
        'Einzelnoten speichern' => ['PUT', 'interns.evaluation.scores.update'],
        'Entscheidung' => ['GET', 'interns.evaluation.decision'],
        'Entscheidung speichern' => ['PUT', 'interns.evaluation.decision.update'],
        'Bewertung abschließen' => ['PUT', 'interns.evaluation.submit'],
        'Freigeben' => ['PUT', 'interns.evaluation.approve'],
        'Etappen' => ['GET', 'interns.evaluation.progress'],
        'Etappen speichern' => ['PUT', 'interns.evaluation.progress.update'],
        'Neue Tageskarte' => ['GET', 'interns.evaluation.daily-cards.create'],
        'Tageskarte anlegen' => ['POST', 'interns.evaluation.daily-cards.store'],
        'Tageskarte bearbeiten' => ['GET', 'interns.evaluation.daily-cards.edit'],
        'Tageskarte speichern' => ['PUT', 'interns.evaluation.daily-cards.update'],
        'Tageskarte löschen' => ['DELETE', 'interns.evaluation.daily-cards.destroy'],
        'Neue Wochenkarte' => ['GET', 'interns.evaluation.weekly-cards.create'],
        'Wochenkarte anlegen' => ['POST', 'interns.evaluation.weekly-cards.store'],
        'Wochenkarte bearbeiten' => ['GET', 'interns.evaluation.weekly-cards.edit'],
        'Wochenkarte speichern' => ['PUT', 'interns.evaluation.weekly-cards.update'],
        'Wochenkarte löschen' => ['DELETE', 'interns.evaluation.weekly-cards.destroy'],
    ];
}

/**
 * Die Adresse einer Route des Bogens für diesen Praktikanten.
 *
 * Damit es die Tages- und Wochenkarten in der Adresse wirklich gibt, bekommt der Praktikant eine Bewertung mit je einer Karte.
 */
function evaluationAddress(string $routeName, Intern $intern): string
{
    $evaluation = Evaluation::factory()->for($intern)->create();

    $parameters = [
        'intern' => $intern,
        'dailyCard' => DailyCard::factory()->for($evaluation)->create(),
        'weeklyCard' => WeeklyCard::factory()->for($evaluation)->create(),
    ];

    return route($routeName, Arr::only($parameters, Route::getRoutes()->getByName($routeName)->parameterNames()));
}
