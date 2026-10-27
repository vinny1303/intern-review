<?php

use App\Models\Criterion;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\InternshipType;
use App\Models\User;
use Database\Seeders\CriterionSeeder;

/*
 * Eichteil und Prüfblick in der Oberfläche (Roadmap-Schritt 8).
 * Den Eichteil gibt es nur bei Zielgruppen mit Eichteil. Der Prüfblick rechnet sich daraus
 * und lässt sich auf der Seite Einzelnoten überschreiben.
 */

beforeEach(function () {
    $this->seed(CriterionSeeder::class);
    $this->mentor = User::factory()->for(Department::factory())->create();
    $this->calibrationCriterion = Criterion::where('is_calculated', true)->sole();
});

it('zeigt den berechneten Prüfblick beim Eichteil auf der Bogen-Übersicht', function () {
    $intern = Intern::factory()->for($this->mentor, 'mentor')->create();
    Evaluation::factory()->for($intern)->create(calibrationAnswers(true, true, false));

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $intern))
        ->assertSee('2 von 3 Fehlern gefunden · Prüfblick 3')
        ->assertSee('(berechnet aus dem Eichteil, zählt im Schnitt fachlich mit)');
});

it('bietet den Eichteil ohne Eichteil in der Zielgruppe nicht an', function () {
    $intern = Intern::factory()
        ->for($this->mentor, 'mentor')
        ->for(InternshipType::factory()->withoutCalibration())
        ->create();

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $intern))
        ->assertSee('entfällt für diese Zielgruppe')
        ->assertDontSee(route('interns.evaluation.calibration', $intern));

    $this->actingAs($this->mentor)->get(route('interns.evaluation.calibration', $intern))->assertNotFound();
    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.calibration.update', $intern), ['found_error_obvious' => '1'])
        ->assertNotFound();
});

it('zeigt auf der Seite Einzelnoten den berechneten Prüfblick als Vorauswahl', function () {
    $intern = Intern::factory()->for($this->mentor, 'mentor')->create();
    Evaluation::factory()->for($intern)->create(calibrationAnswers(true, true, false));

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.scores', $intern))
        ->assertSee('name="scores['.$this->calibrationCriterion->id.']" value="" aria-label="Prüfblick: berechnet" checked', false)
        ->assertSee('berechnet: 3');
});

it('lässt den Prüfblick überschreiben und wieder auf berechnet zurückstellen', function () {
    $intern = Intern::factory()->for($this->mentor, 'mentor')->create();
    Evaluation::factory()->for($intern)->create(calibrationAnswers(true, true, false));
    $saveCalibrationGrade = fn (string $value) => $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.scores.update', $intern), ['scores' => [$this->calibrationCriterion->id => $value]]);

    $saveCalibrationGrade('2')->assertSessionHasNoErrors();
    expect($intern->evaluation->scores()->where('criterion_id', $this->calibrationCriterion->id)->sole()->grade)->toBe(2);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $intern))
        ->assertSee('Prüfblick von Hand: 2 (berechnet: 3)')
        ->assertSee('(von Hand gesetzt, berechnet wäre 3)')
        ->assertDontSee('1 von 15 Kriterien bewertet');

    $saveCalibrationGrade('')->assertSessionHasNoErrors();
    expect($intern->evaluation->scores()->count())->toBe(0);
});
