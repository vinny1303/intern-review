<?php

use App\Enums\CriterionArea;
use App\Models\Criterion;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\InternshipType;
use App\Models\Score;
use App\Models\User;
use Database\Seeders\CriterionSeeder;

/*
 * Zielgruppen ohne Noten (Schülerpraktikum, Orientierung): Es gibt keine Einzelnoten,
 * die Bereichsschnitte bleiben leer (Aufgabe, Härtefälle). Erkannt an internship_types.is_graded.
 * Noch als todo markiert: Ist ensureGraded() im Controller und die Absicherung in EvaluationResult fertig, ->todo() entfernen.
 */

beforeEach(function () {
    $this->seed(CriterionSeeder::class);
    $this->mentor = User::factory()->for(Department::factory())->create();
    $this->intern = Intern::factory()
        ->for($this->mentor, 'mentor')
        ->for(InternshipType::factory()->withoutGrades()->create(['name' => 'Schülerpraktikum']))
        ->create(['last_name' => 'Ohne Noten']);
});

it('gibt es die Seite Einzelnoten bei Zielgruppen ohne Noten nicht', function () {
    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.scores', $this->intern))
        ->assertNotFound();
})->todo();

it('speichert bei Zielgruppen ohne Noten keine Einzelnoten', function () {
    $criterion = Criterion::gradable()->first();

    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.scores.update', $this->intern), ['scores' => [$criterion->id => '4']])
        ->assertNotFound();

    expect(Score::count())->toBe(0);
})->todo();

it('lässt Zielgruppen mit Noten, aber ohne Eichteil, weiter Einzelnoten vergeben', function () {
    // Azubi-Anwärter: benotet, aber ohne Eichteil. Für die Einzelnoten zählt is_graded, nicht has_calibration.
    $apprentice = Intern::factory()
        ->for($this->mentor, 'mentor')
        ->for(InternshipType::factory()->withoutCalibration()->create())
        ->create();

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.scores', $apprentice))
        ->assertOk();

    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.scores.update', $apprentice), ['scores' => [Criterion::gradable()->first()->id => '3']])
        ->assertRedirect(route('interns.evaluation.show', $apprentice));
})->todo();

it('zeigt auf der Übersicht bei den Einzelnoten „entfällt“ und keinen Link', function () {
    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSeeInOrder(['Einzelnoten', 'entfällt für diese Zielgruppe'])
        ->assertDontSee(route('interns.evaluation.scores', $this->intern));
})->todo();

it('lässt die Schnitte leer, auch wenn noch Noten gespeichert sind', function () {
    // Härtefall der Aufgabe: Die Zielgruppe wird nachträglich geändert, nachdem Noten gesetzt sind.
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    foreach (Criterion::gradable()->get() as $criterion) {
        Score::factory()->for($evaluation)->for($criterion)->create(['grade' => 4]);
    }

    $result = $this->intern->fresh()->load('internshipType', 'evaluation.scores.criterion')->evaluationResult();

    expect($result->average(CriterionArea::Technical))->toBeNull()
        ->and($result->notObservedCount())->toBe(0)
        ->and($result->technicalGradeFourCount())->toBe(0);

    $this->actingAs($this->mentor)
        ->get(route('matrix'))
        ->assertSee('Ohne Noten')
        ->assertDontSee('4,00');
})->todo();
