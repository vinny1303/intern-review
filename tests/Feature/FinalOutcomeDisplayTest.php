<?php

use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationStatus;
use App\Models\Intern;
use App\Models\User;

/*
 * Anzeige nach dem Abschließen (O26): Übersicht und Kasten „Endabnahme“ des Leiters.
 * Noch als todo markiert, was EvaluationResult::isFinal braucht: Ist es fertig, ->todo() entfernen.
 */

beforeEach(function () {
    $this->seed();
    // Die Beispielzeile aus der Excel: Belastbar? ja, Schwelle erfüllt, Vorschlag weiterverfolgen.
    // Mit der Empfehlung „offen“ weicht sie vom Vorschlag ab.
    $this->intern = Intern::where('last_name', 'Praktikant')->sole();
    $this->intern->evaluation->update(['recommendation' => EvaluationRecommendation::Open]);
});

it('zeigt auf der Übersicht nach dem Abschließen Belastbar?, Schwelle, Vorschlag und „abweichend“', function () {
    $this->actingAs($this->intern->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSeeInOrder(['Belastbar?', 'ja', 'Schwelle', 'erfüllt', 'Vorschlag:', 'weiterverfolgen', 'Empfehlung:', 'offen', 'abweichend']);
})->todo();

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
        ->assertSeeInOrder(['Endabnahme', 'Vorschlag:', 'weiterverfolgen', 'Empfehlung:', 'offen', 'abweichend', 'Freigeben']);
});
