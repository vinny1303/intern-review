<?php

use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationStatus;
use App\Models\Criterion;
use App\Models\DailyCard;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\Score;
use App\Models\User;
use Database\Seeders\CriterionSeeder;

/*
 * Bewertung abschließen (O26): Der Betreuer gibt die Bewertung zur Prüfung an den Leiter.
 * Gibt es Warnungen, schließt sie erst nach „Trotzdem abschließen“ ab.
 */

beforeEach(function () {
    $this->seed(CriterionSeeder::class);
    $this->mentor = User::factory()->for(Department::factory())->create();
    $this->intern = Intern::factory()->for($this->mentor, 'mentor')->create();
    $this->evaluation = Evaluation::factory()->for($this->intern)->create();
    $this->decision = ['recommendation' => 'pursue', 'justification' => 'Findet Fehler selbst. Fragt nach, wenn er hängt.'];
    $this->travelTo('2026-10-30');
});

it('schließt die Bewertung ab und setzt das Datum', function () {
    foreach (Criterion::gradable()->get() as $criterion) {
        Score::factory()->for($this->evaluation)->for($criterion)->create(['grade' => 3]);
    }
    // ein vollständiger Bogen: ab 4 Beobachtungstagen zählen auch die Noten aus der Belegkarte (O20)
    DailyCard::factory()->for($this->evaluation)->count(4)->create();

    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.submit', $this->intern), $this->decision)
        ->assertRedirect(route('interns.evaluation.show', $this->intern))
        ->assertSessionHas('status', 'Bewertung abgeschlossen. Sie liegt jetzt dem Leiter zur Prüfung vor.');

    $this->evaluation->refresh();
    expect($this->evaluation->status)->toBe(EvaluationStatus::Submitted)
        ->and($this->evaluation->submitted_at->toDateString())->toBe('2026-10-30')
        ->and($this->evaluation->recommendation)->toBe(EvaluationRecommendation::Pursue)
        ->and($this->evaluation->justification)->toBe($this->decision['justification']);
});

it('schließt bei Warnungen nicht ab, sondern zeigt sie mit den Eingaben wieder', function () {
    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.submit', $this->intern), $this->decision)
        ->assertRedirect(route('interns.evaluation.decision', $this->intern))
        ->assertSessionHas('submissionWarnings', ['Noch 15 von 15 Kriterien offen.'])
        ->assertSessionHasInput('justification', $this->decision['justification']);

    $this->evaluation->refresh();
    expect($this->evaluation->status)->toBe(EvaluationStatus::InProgress)
        ->and($this->evaluation->recommendation)->toBeNull();
});

it('schließt trotz Warnungen ab, wenn der Betreuer bestätigt', function () {
    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.submit', $this->intern), [...$this->decision, 'confirmed' => '1'])
        ->assertRedirect(route('interns.evaluation.show', $this->intern));

    expect($this->evaluation->refresh()->status)->toBe(EvaluationStatus::Submitted);
});

it('verlangt zum Abschließen Empfehlung und Begründung', function () {
    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.submit', $this->intern), ['recommendation' => '', 'justification' => '', 'confirmed' => '1'])
        ->assertSessionHasErrors([
            'recommendation' => 'Zum Abschließen bitte entscheiden: weiterverfolgen oder nicht weiterverfolgen.',
            'justification' => 'Zum Abschließen bitte die Empfehlung begründen.',
        ]);

    expect($this->evaluation->refresh()->status)->toBe(EvaluationStatus::InProgress);
});

it('schließt mit „open“ nicht ab, das heißt noch nicht entschieden', function () {
    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.submit', $this->intern), [...$this->decision, 'recommendation' => 'open', 'confirmed' => '1'])
        ->assertSessionHasErrors('recommendation');

    expect($this->evaluation->refresh()->status)->toBe(EvaluationStatus::InProgress);
});

it('schließt eine abgeschlossene Bewertung nicht noch einmal ab', function () {
    $this->evaluation->update(['status' => EvaluationStatus::Submitted, 'submitted_at' => '2026-10-29']);

    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.submit', $this->intern), [...$this->decision, 'confirmed' => '1'])
        ->assertForbidden();

    expect($this->evaluation->refresh()->submitted_at->toDateString())->toBe('2026-10-29');
});

it('zeigt die Warnungen auf der Seite Entscheidung mit „Trotzdem abschließen“', function () {
    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.decision', $this->intern))
        ->assertSee('Bewertung abschließen')
        ->assertDontSee('Trotzdem abschließen');

    $this->withSession(['submissionWarnings' => ['Noch 2 von 15 Kriterien offen.']])
        ->get(route('interns.evaluation.decision', $this->intern))
        ->assertSeeInOrder(['Wirklich abschließen?', 'Noch 2 von 15 Kriterien offen.', 'Trotzdem abschließen', 'Deine Entscheidung']);
});
