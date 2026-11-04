<?php

use App\Enums\CriterionArea;
use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationStatus;
use App\Models\Criterion;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\Score;
use App\Models\User;

/*
 * Die Matrix (Roadmap-Schritt 11): alle Praktikanten, die man sehen darf, nebeneinander,
 * mit Schnitten, Schwelle, Empfehlung und Belastbar? in den Farben der Excel.
 * Schwelle und Belastbar? erst, wenn der Betreuer abgeschlossen hat (O26).
 */

beforeEach(function () {
    $this->department = Department::factory()->create();
    $this->mentor = User::factory()->for($this->department)->create(['name' => 'Bettina Betreuerin']);
});

it('schickt Gäste zur Anmeldung', function () {
    $this->get(route('matrix'))->assertRedirect(route('login'));
});

it('ist von der Übersicht aus verlinkt', function () {
    $this->actingAs($this->mentor)->get(route('dashboard'))->assertSee(route('matrix'));
});

it('zeigt einem Betreuer nur seine eigenen Praktikanten', function () {
    Intern::factory()->for($this->mentor, 'mentor')->create(['first_name' => 'Eigene', 'last_name' => 'Praktikantin']);
    Intern::factory()->for(User::factory()->for($this->department), 'mentor')->create(['first_name' => 'Fremder', 'last_name' => 'Praktikant']);

    $this->actingAs($this->mentor)
        ->get(route('matrix'))
        ->assertOk()
        ->assertSee('Eigene Praktikantin')
        ->assertDontSee('Fremder Praktikant');
});

it('zeigt dem Abteilungsleiter alle Praktikanten der Abteilung mit ihrem Betreuer', function () {
    Intern::factory()->for($this->mentor, 'mentor')->create(['first_name' => 'Eigene', 'last_name' => 'Praktikantin']);
    Intern::factory()->for(User::factory()->for(Department::factory()), 'mentor')->create(['first_name' => 'Andere', 'last_name' => 'Abteilung']);

    $this->actingAs($this->department->head)
        ->get(route('matrix'))
        ->assertOk()
        ->assertSee(['Eigene Praktikantin', 'Bettina Betreuerin'])
        ->assertDontSee('Andere Abteilung');
});

it('färbt die Schnitte wie die Excel', function (array $grades, string $expectedCell) {
    $evaluation = Evaluation::factory()->for(Intern::factory()->for($this->mentor, 'mentor'))->create();

    foreach ($grades as $grade) {
        Score::factory()
            ->for($evaluation)
            ->for(Criterion::factory()->state(['area' => CriterionArea::Technical]))
            ->create(['grade' => $grade]);
    }

    $this->actingAs($this->mentor)
        ->get(route('matrix'))
        ->assertSee($expectedCell, false);
})->with([
    'ab 3,5 grün' => [[4, 3], 'bg-green-100 text-green-800">3,50'],
    'ab 3,0 gelb' => [[3, 3], 'bg-yellow-100 text-yellow-800">3,00'],
    'darunter rot' => [[3, 2], 'bg-red-100 text-red-800">2,50'],
]);

it('zeigt einen Strich ohne Noten und die Empfehlung in Farbe', function () {
    Evaluation::factory()
        ->for(Intern::factory()->for($this->mentor, 'mentor'))
        ->create(['recommendation' => EvaluationRecommendation::DoNotPursue]);

    $this->actingAs($this->mentor)
        ->get(route('matrix'))
        ->assertSee('text-gray-400">–', false)
        ->assertSee('bg-red-100 text-red-800">nicht weiterverfolgen', false);
});

it('zeigt Schwelle und Belastbar? nach dem Abschließen, in der Reihenfolge der Excel', function (EvaluationStatus $status) {
    $this->seed();
    // Die Beispielzeile aus der Excel: Schwelle erfüllt, Empfehlung weiterverfolgen, Belastbar? ja
    $intern = Intern::where('last_name', 'Praktikant')->sole();
    $intern->evaluation->update(['status' => $status]);

    $this->actingAs($intern->mentor)
        ->get(route('matrix'))
        ->assertSeeInOrder(['<th>Persönlich</th>', '<th>Schwelle</th>', '<th>Empfehlung</th>', '<th>Belastbar?</th>'], false)
        ->assertSeeInOrder(['Beispiel Praktikant', '3,14', '3,20', '3,67', 'erfüllt', 'weiterverfolgen', 'ja']);
})->with([
    'zur Prüfung' => EvaluationStatus::Submitted,
    'freigegeben' => EvaluationStatus::Approved,
]);

it('zeigt Schwelle und Belastbar? als Strich, solange die Bewertung in Arbeit ist', function () {
    $this->seed();
    $intern = Intern::where('last_name', 'Praktikant')->sole();
    $intern->evaluation->update(['status' => EvaluationStatus::InProgress]);

    $this->actingAs($intern->mentor)
        ->get(route('matrix'))
        ->assertSeeInOrder(['Beispiel Praktikant', '3,67', 'text-gray-400">–', 'weiterverfolgen', 'text-gray-400">–'], false)
        ->assertDontSee('erfüllt');
});
