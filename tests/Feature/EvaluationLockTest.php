<?php

use App\Enums\EvaluationStatus;
use App\Models\Criterion;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\User;
use Database\Seeders\CriterionSeeder;

/*
 * Sperre nach dem Abschließen (O26): Nur eine Bewertung in Arbeit darf der Betreuer bearbeiten.
 * Zur Prüfung und freigegeben ist sie für ihn gesperrt, auch über die Adresszeile.
 */

beforeEach(function () {
    $this->mentor = User::factory()->for(Department::factory())->create();
    $this->intern = Intern::factory()->for($this->mentor, 'mentor')->create();
});

it('sperrt alle Seiten zum Bearbeiten, sobald die Bewertung abgeschlossen ist', function (EvaluationStatus $status, string $routeName) {
    Evaluation::factory()->for($this->intern)->create(['status' => $status, 'submitted_at' => '2026-10-30']);

    $this->actingAs($this->mentor)
        ->get(route($routeName, $this->intern))
        ->assertForbidden()
        ->assertSee('Diese Bewertung ist abgeschlossen und kann nicht mehr bearbeitet werden.');
})->with([
    'zur Prüfung' => EvaluationStatus::Submitted,
    'freigegeben' => EvaluationStatus::Approved,
])->with([
    'Eichteil' => 'interns.evaluation.calibration',
    'Belegkarte' => 'interns.evaluation.observations',
    'Einzelnoten' => 'interns.evaluation.scores',
    'Entscheidung' => 'interns.evaluation.decision',
    'Neue Tageskarte' => 'interns.evaluation.daily-cards.create',
    'Neue Wochenkarte' => 'interns.evaluation.weekly-cards.create',
]);

it('speichert in einer abgeschlossenen Bewertung nichts mehr', function () {
    $this->seed(CriterionSeeder::class);
    $evaluation = Evaluation::factory()->for($this->intern)->create(['status' => EvaluationStatus::Submitted]);
    $criterion = Criterion::gradable()->first();

    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.scores.update', $this->intern), ['scores' => [$criterion->id => '4']])
        ->assertForbidden();

    expect($evaluation->scores()->count())->toBe(0);
});

it('zeigt auf der Übersicht den Stand und keine Links zum Bearbeiten mehr', function () {
    Evaluation::factory()->for($this->intern)->create(['status' => EvaluationStatus::Submitted, 'submitted_at' => '2026-10-30']);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertOk()
        ->assertSee('zur Prüfung seit 30.10.2026, für den Betreuer gesperrt')
        ->assertDontSee(route('interns.evaluation.scores', $this->intern))
        ->assertDontSee(route('interns.evaluation.decision', $this->intern));
});

it('lässt eine Bewertung in Arbeit weiter bearbeiten', function () {
    Evaluation::factory()->for($this->intern)->create();

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSeeInOrder(['Stand:', 'in Arbeit'])
        ->assertSee(route('interns.evaluation.scores', $this->intern));

    $this->actingAs($this->mentor)->get(route('interns.evaluation.scores', $this->intern))->assertOk();
});
