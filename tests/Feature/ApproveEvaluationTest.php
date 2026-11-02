<?php

use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationStatus;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\User;

/*
 * Freigeben (O26): Der Leiter macht die Endabnahme einer Bewertung, die zur Prüfung liegt.
 * Noch als todo markiert, was InternPolicy::approve oder EvaluationController::approve braucht:
 * Sind beide fertig, ->todo() entfernen.
 */

beforeEach(function () {
    $this->department = Department::factory()->create();
    $this->head = $this->department->head;
    $this->mentor = User::factory()->for($this->department)->create();
    $this->intern = Intern::factory()->for($this->mentor, 'mentor')->create();
    $this->evaluation = Evaluation::factory()->for($this->intern)->create([
        'status' => EvaluationStatus::Submitted,
        'submitted_at' => '2026-11-02',
        'recommendation' => EvaluationRecommendation::Pursue,
        'justification' => 'Findet Fehler selbst. Fragt nach, wenn er hängt.',
    ]);
    $this->travelTo('2026-11-03');
});

// --- Wer darf freigeben? (InternPolicy::approve) ---

it('lässt den Leiter eine Bewertung zur Prüfung freigeben', function () {
    expect($this->head->can('approve', $this->intern))->toBeTrue();
})->todo();

it('lässt den Leiter seine eigene Bewertung freigeben, wenn er selbst Betreuer ist (O11)', function () {
    $ownIntern = Intern::factory()->for($this->head, 'mentor')->create();
    Evaluation::factory()->for($ownIntern)->create(['status' => EvaluationStatus::Submitted]);

    expect($this->head->can('approve', $ownIntern))->toBeTrue();
})->todo();

it('lässt nur freigeben, was zur Prüfung liegt', function (EvaluationStatus $status) {
    $this->evaluation->update(['status' => $status]);

    expect($this->head->can('approve', $this->intern))->toBeFalse();
})->with([
    'in Arbeit' => EvaluationStatus::InProgress,
    'schon freigegeben' => EvaluationStatus::Approved,
]);

it('lässt ohne Bewertung nicht freigeben', function () {
    $internWithoutEvaluation = Intern::factory()->for($this->mentor, 'mentor')->create();

    expect($this->head->can('approve', $internWithoutEvaluation))->toBeFalse();
});

it('lässt weder den Betreuer noch einen fremden Leiter freigeben', function () {
    $otherHead = Department::factory()->create()->head;

    expect($this->mentor->can('approve', $this->intern))->toBeFalse()
        ->and($otherHead->can('approve', $this->intern))->toBeFalse();
});

// --- Freigeben (EvaluationController::approve) ---

it('gibt die Bewertung frei und setzt das Datum der Endabnahme', function () {
    $this->actingAs($this->head)
        ->put(route('interns.evaluation.approve', $this->intern))
        ->assertRedirect(route('interns.evaluation.show', $this->intern))
        ->assertSessionHas('status', 'Bewertung freigegeben.');

    $this->evaluation->refresh();
    expect($this->evaluation->status)->toBe(EvaluationStatus::Approved)
        ->and($this->evaluation->final_review_date->toDateString())->toBe('2026-11-03');
})->todo();

it('verweigert dem Betreuer das Freigeben', function () {
    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.approve', $this->intern))
        ->assertForbidden();

    expect($this->evaluation->refresh()->status)->toBe(EvaluationStatus::Submitted);
})->todo();

// --- Anzeige auf der Übersicht ---

it('zeigt dem Leiter auf der Übersicht Empfehlung, Begründung und „Freigeben“', function () {
    $this->actingAs($this->head)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSeeInOrder(['Endabnahme', 'weiterverfolgen', 'Findet Fehler selbst. Fragt nach, wenn er hängt.', 'Freigeben']);
})->todo();

it('zeigt dem Betreuer keinen Button „Freigeben“', function () {
    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertOk()
        ->assertDontSee(route('interns.evaluation.approve', $this->intern));
});
