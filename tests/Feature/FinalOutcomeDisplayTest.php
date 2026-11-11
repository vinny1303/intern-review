<?php

use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationStatus;
use App\Models\Intern;
use App\Models\User;

/*
 * Anzeige nach dem Abschließen (O26): Übersicht und Kasten „Endabnahme“ des Leiters.
 */

beforeEach(function () {
    $this->seed();
    // Die Beispielzeile aus der Excel: Belastbar? ja, Schwelle erfüllt, Vorschlag weiterverfolgen.
    // Mit der Empfehlung „nicht weiterverfolgen“ weicht sie vom Vorschlag ab.
    $this->intern = Intern::where('last_name', 'Praktikant')->sole();
    $this->intern->evaluation->update(['recommendation' => EvaluationRecommendation::DoNotPursue]);
});

it('zeigt auf der Übersicht nach dem Abschließen Belastbar?, Schwelle, Vorschlag und „abweichend“', function () {
    $this->actingAs($this->intern->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSeeInOrder(['Belastbar?', 'ja', 'Schwelle', 'erfüllt', 'Vorschlag:', 'weiterverfolgen', 'Empfehlung:', 'nicht weiterverfolgen', 'abweichend']);
});

it('zeigt die Begründung auf der Übersicht auch nach dem Freigeben', function () {
    $this->intern->evaluation->update(['status' => EvaluationStatus::Approved, 'justification' => 'Fachlich stark, sucht aber eine Stelle im Vertrieb.']);

    $this->actingAs($this->intern->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSeeInOrder(['Auswertung', 'Empfehlung:', 'nicht weiterverfolgen', 'Begründung:', 'Fachlich stark, sucht aber eine Stelle im Vertrieb.']);
});

it('zeigt auf der Übersicht in Arbeit noch kein Ergebnis', function () {
    $this->intern->evaluation->update(['status' => EvaluationStatus::InProgress]);

    $this->actingAs($this->intern->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSee('sobald der Betreuer abgeschlossen hat')
        ->assertDontSee('Vorschlag:')
        ->assertDontSee('abweichend');
});

it('zeigt dem Leiter im Kasten „Endabnahme“ den Vorschlag und „abweichend“', function () {
    $this->intern->evaluation->update(['status' => EvaluationStatus::Submitted]);

    $this->actingAs(User::where('email', 'leiter@example.com')->sole())
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSeeInOrder(['Endabnahme', 'Vorschlag:', 'weiterverfolgen', 'Empfehlung:', 'nicht weiterverfolgen', 'abweichend', 'Freigeben']);
});
