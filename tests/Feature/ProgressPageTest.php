<?php

use App\Enums\EvaluationStatus;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\InternshipType;
use App\Models\Milestone;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/*
 * Abschnitt Etappen (Kurzbogen, 08 S. 6 f.; O41, O42): An welchem Tag hat der Praktikant welche Etappe erreicht?
 * Bei Zielgruppen ohne Noten steht der Abschnitt auf der Übersicht an der Stelle der Einzelnoten.
 */

beforeEach(function () {
    $this->travelTo('2026-11-12');
    $this->mentor = User::factory()->for(Department::factory())->create();
    $this->schoolInternship = InternshipType::factory()->withoutGrades()->create();
    [$this->s1, $this->s2, $this->s3] = Milestone::factory()->count(3)->for($this->schoolInternship)->sequence(
        ['code' => 'S1', 'name' => 'HTML-Tutorial durchgearbeitet', 'sort_order' => 1],
        ['code' => 'S2', 'name' => 'eigene Vorstellungsseite steht', 'sort_order' => 2],
        ['code' => 'S3', 'name' => 'Seite mit CSS gestaltet', 'sort_order' => 3],
    )->create()->all();
    // Montag, 09.11. bis Freitag, 20.11.2026, heute ist Donnerstag, 12.11.
    $this->intern = Intern::factory()
        ->for($this->mentor, 'mentor')
        ->for($this->schoolInternship)
        ->create(['start_date' => '2026-11-09', 'end_date' => '2026-11-20']);
});

it('zeigt die Etappen der Zielgruppe und wann sie erreicht wurden', function () {
    Evaluation::factory()->for($this->intern)->create()->milestones()->attach($this->s2, ['reached_on' => '2026-11-10']);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.progress', $this->intern))
        ->assertOk()
        ->assertSeeInOrder(['S1 – HTML-Tutorial durchgearbeitet', 'S2 – eigene Vorstellungsseite steht', 'S3 – Seite mit CSS gestaltet'])
        ->assertSee('value="2026-11-10"', false);
});

it('speichert, an welchem Tag eine Etappe erreicht wurde, ein leeres Feld heißt nicht erreicht', function () {
    saveProgress($this->mentor, $this->intern, [$this->s1->id => '2026-11-10', $this->s2->id => '', $this->s3->id => ''])
        ->assertRedirect(route('interns.evaluation.show', $this->intern))
        ->assertSessionHas('status', 'Etappen gespeichert.');

    $reached = $this->intern->fresh()->evaluation->milestones;

    expect($reached->pluck('code')->all())->toBe(['S1'])
        ->and($reached->first()->pivot->reached_on->toDateString())->toBe('2026-11-10');
});

it('ändert das Datum und nimmt eine Etappe wieder heraus, wenn ihr Feld geleert wird', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    $evaluation->milestones()->attach([
        $this->s1->id => ['reached_on' => '2026-11-09'],
        $this->s2->id => ['reached_on' => '2026-11-10'],
    ]);

    saveProgress($this->mentor, $this->intern, [$this->s1->id => '2026-11-11', $this->s2->id => '', $this->s3->id => ''])
        ->assertSessionHasNoErrors();

    $reached = $evaluation->fresh()->milestones;

    expect($reached->pluck('code')->all())->toBe(['S1'])
        ->and($reached->first()->pivot->reached_on->toDateString())->toBe('2026-11-11');
});

it('nimmt nur einen Tag im Praktikum an, der nicht in der Zukunft liegt', function (string $today, string $reachedOn, string $message) {
    $this->travelTo($today);

    saveProgress($this->mentor, $this->intern, [$this->s1->id => $reachedOn])
        ->assertSessionHasErrors(['milestones.'.$this->s1->id => $message]);

    expect(Evaluation::count())->toBe(0);
})->with([
    'vor dem Beginn' => ['2026-11-12', '2026-11-08', 'Das Datum muss im Praktikum liegen, also ab dem 09.11.2026.'],
    'in der Zukunft' => ['2026-11-12', '2026-11-13', 'Eine Etappe in der Zukunft ist noch nicht erreicht.'],
    'nach dem Ende' => ['2026-11-25', '2026-11-23', 'Das Datum muss im Praktikum liegen, also bis zum 20.11.2026.'],
    'kein Datum' => ['2026-11-12', '2026-13-01', 'Bitte ein gültiges Datum eingeben.'],
]);

it('nimmt nur Etappen der eigenen Zielgruppe an', function () {
    $foreignMilestone = Milestone::factory()->create(['code' => 'S1']);

    saveProgress($this->mentor, $this->intern, [$foreignMilestone->id => '2026-11-10'])
        ->assertSessionHasErrors(['milestones' => 'Bitte nur die Etappen dieser Zielgruppe eintragen.']);

    expect(Evaluation::count())->toBe(0);
});

it('hat bei Zielgruppen ohne Etappen keine Seite Etappen', function () {
    $intern = Intern::factory()->for($this->mentor, 'mentor')->create();

    $this->actingAs($this->mentor)->get(route('interns.evaluation.progress', $intern))->assertNotFound();
    saveProgress($this->mentor, $intern, [])->assertNotFound();
});

it('lässt nur den Betreuer die Etappen bearbeiten, solange die Bewertung in Arbeit ist', function () {
    $otherMentor = User::factory()->for($this->mentor->department)->create();

    $this->actingAs($otherMentor)->get(route('interns.evaluation.progress', $this->intern))->assertForbidden();
    saveProgress($otherMentor, $this->intern, [$this->s1->id => '2026-11-10'])->assertForbidden();

    Evaluation::factory()->for($this->intern)->create(['status' => EvaluationStatus::Submitted]);

    saveProgress($this->mentor, $this->intern->fresh(), [$this->s1->id => '2026-11-10'])->assertForbidden();
    expect($this->intern->evaluation->milestones)->toBeEmpty();
});

it('zeigt auf der Übersicht an der Stelle der Einzelnoten, wie viele Etappen erreicht sind', function () {
    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSeeInOrder(['Belegkarte', 'Etappen', '0 von 3 erreicht', 'Entscheidung'])
        ->assertSee(route('interns.evaluation.progress', $this->intern))
        ->assertDontSee('<td>Einzelnoten</td>', false);

    Evaluation::factory()->for($this->intern)->create()->milestones()->attach([
        $this->s1->id => ['reached_on' => '2026-11-10'],
        $this->s2->id => ['reached_on' => '2026-11-11'],
    ]);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSee('2 von 3 erreicht');
});

it('zeigt bei Zielgruppen mit Noten die Einzelnoten und keine Etappen', function () {
    $intern = Intern::factory()->for($this->mentor, 'mentor')->create();

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $intern))
        ->assertOk()
        ->assertSeeInOrder(['Belegkarte', 'Einzelnoten', 'Entscheidung'])
        ->assertSee(route('interns.evaluation.scores', $intern))
        ->assertDontSee('<td>Etappen</td>', false);
});

/**
 * Schickt das Formular Etappen ab: je Etappe-id der Tag oder leer.
 *
 * @param  array<int, string>  $milestones
 */
function saveProgress(User $user, Intern $intern, array $milestones): TestResponse
{
    return test()->actingAs($user)->put(route('interns.evaluation.progress.update', $intern), ['milestones' => $milestones]);
}
