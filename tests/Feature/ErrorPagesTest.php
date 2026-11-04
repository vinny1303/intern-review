<?php

use App\Enums\EvaluationStatus;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\User;

/*
 * Eigene Fehlerseiten (Roadmap 13): Jeder Härtefall führt zu einer verständlichen Meldung, nie zu einer weißen Seite.
 */

beforeEach(function () {
    $this->mentor = User::factory()->for(Department::factory())->create();
    $this->intern = Intern::factory()->for($this->mentor, 'mentor')->create();
});

it('zeigt bei einem fremden Bogen „Kein Zugriff“ auf Deutsch und den Weg zurück', function () {
    $this->actingAs(User::factory()->for(Department::factory())->create())
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertForbidden()
        ->assertSee('Kein Zugriff')
        ->assertSee('Diese Seite darfst du nicht öffnen.')
        ->assertSee(route('dashboard'))
        ->assertDontSee('This action is unauthorized.');
});

it('nennt auf der Seite „Kein Zugriff“ den Grund, wenn die Policy einen hat', function () {
    Evaluation::factory()->for($this->intern)->create(['status' => EvaluationStatus::Submitted]);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.decision', $this->intern))
        ->assertForbidden()
        ->assertSee('Diese Bewertung ist abgeschlossen und kann nicht mehr bearbeitet werden.')
        ->assertDontSee('Diese Seite darfst du nicht öffnen.');
});

it('zeigt bei einer unbekannten Adresse „Nicht gefunden“ ohne technische Meldung', function () {
    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', 9999))
        ->assertNotFound()
        ->assertSee('Nicht gefunden')
        ->assertSee(route('dashboard'))
        ->assertDontSee('No query results');
});
