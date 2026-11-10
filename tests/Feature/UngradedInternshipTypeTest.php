<?php

use App\Enums\CriterionArea;
use App\Enums\EvaluationStatus;
use App\Models\Criterion;
use App\Models\DailyCard;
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
});

it('speichert bei Zielgruppen ohne Noten keine Einzelnoten', function () {
    $criterion = Criterion::gradable()->first();

    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.scores.update', $this->intern), ['scores' => [$criterion->id => '4']])
        ->assertNotFound();

    expect(Score::count())->toBe(0);
});

it('lässt Zielgruppen mit Noten, aber ohne Eichteil, weiter Einzelnoten vergeben', function () {
    // Benotet, aber ohne Eichteil. Für die Einzelnoten zählt is_graded, nicht has_calibration.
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
});

it('zeigt auf der Übersicht bei den Einzelnoten „entfällt“ und keinen Link', function () {
    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSeeInOrder(['Einzelnoten', 'entfällt für diese Zielgruppe'])
        ->assertDontSee(route('interns.evaluation.scores', $this->intern));
});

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
});

/*
 * O39: Bei Zielgruppen ohne Noten gibt es keine Empfehlung (08, S. 6 f.; 10, Nachtrag 28.09.).
 * Statt der Begründung trägt der Betreuer die Beobachtung ein, drei Sätze wie im Kurzbogen.
 */

it('zeigt auf der Seite Entscheidung statt der Empfehlung „entfällt“ und fragt nach der Beobachtung', function () {
    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.decision', $this->intern))
        ->assertOk()
        ->assertSee('Diese Zielgruppe hat keine Noten.')
        ->assertSeeInOrder(['Empfehlung:', 'entfällt für diese Zielgruppe'])
        ->assertSee('<label for="justification">Beobachtung</label>', false)
        ->assertDontSee('id="recommendation"', false)
        ->assertDontSee('Ein Grenzfall');
});

it('schließt ohne Empfehlung ab, sobald die Beobachtung eingetragen ist', function () {
    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.submit', $this->intern), ['justification' => 'Interessiert. Versteht schnell. Fragt viel nach.'])
        ->assertRedirect(route('interns.evaluation.show', $this->intern));

    expect($this->intern->evaluation()->sole())
        ->status->toBe(EvaluationStatus::Submitted)
        ->recommendation->toBeNull();
});

it('verlangt zum Abschließen die Beobachtung', function () {
    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.submit', $this->intern), ['justification' => ''])
        ->assertSessionHasErrors(['justification' => 'Zum Abschließen bitte die Beobachtung eintragen.']);
});

it('nimmt bei Zielgruppen ohne Noten keine Empfehlung an', function (string $routeName) {
    $this->actingAs($this->mentor)
        ->put(route($routeName, $this->intern), ['recommendation' => 'pursue', 'justification' => 'Interessiert. Versteht schnell. Fragt viel nach.'])
        ->assertSessionHasErrors(['recommendation' => 'Diese Zielgruppe hat keine Empfehlung.']);

    expect($this->intern->evaluation?->recommendation)->toBeNull();
})->with([
    'Speichern' => 'interns.evaluation.decision.update',
    'Abschließen' => 'interns.evaluation.submit',
]);

it('zeigt dem Leiter bei der Endabnahme die Beobachtung statt Vorschlag und Empfehlung', function () {
    Evaluation::factory()->for($this->intern)->create([
        'status' => EvaluationStatus::Submitted,
        'submitted_at' => '2026-11-04',
        'justification' => 'Interessiert. Versteht schnell. Fragt viel nach.',
    ]);

    $this->actingAs($this->mentor->department->head)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSeeInOrder(['Endabnahme', 'Beobachtung:', 'Interessiert. Versteht schnell. Fragt viel nach.', 'Freigeben'])
        ->assertDontSee('Vorschlag:')
        ->assertDontSee('Empfehlung:');
});

it('zeigt in der Matrix bei der Empfehlung „entfällt“', function () {
    // in Arbeit: Schwelle und Belastbar? stehen noch als Strich da, „entfällt“ kommt nur von der Empfehlung
    $this->actingAs($this->mentor)
        ->get(route('matrix'))
        ->assertSee('<span class="text-gray-500">entfällt</span>', false);
});

it('zeigt auf der Übersicht, ob die Beobachtung eingetragen ist', function () {
    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSee('noch keine Beobachtung')
        ->assertDontSee('noch nicht entschieden');

    Evaluation::factory()->for($this->intern)->create(['justification' => 'Interessiert. Versteht schnell. Fragt viel nach.']);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSee('Beobachtung eingetragen');
});

/*
 * Belegkarte im Kurzbogen (08, S. 6 f.): ohne Noten nur NF, AN und KO, „was ohne Fachkenntnis beobachtbar ist“.
 */

it('hat auf Tages- und Wochenkarte nur NF, AN und KO', function () {
    $this->travelTo('2026-11-25');
    // 3 Wochen ab Montag, 02.11.: Tageskarten in Woche 1 und 2, Wochenkarte W3 ab 16.11.
    $intern = Intern::factory()->for($this->mentor, 'mentor')->for($this->intern->internshipType)
        ->create(['start_date' => '2026-11-02', 'end_date' => '2026-11-22']);

    foreach ([route('interns.evaluation.daily-cards.create', $intern), route('interns.evaluation.weekly-cards.create', $intern)] as $url) {
        $this->actingAs($this->mentor)
            ->get($url)
            ->assertOk()
            ->assertSee('name="asked_unprompted_count"', false)
            ->assertSee('name="needed_push_count"', false)
            ->assertSee('name="talked_to_colleagues_count"', false)
            ->assertDontSee('name="self_tested_count"', false)
            ->assertDontSee('name="found_own_errors_count"', false)
            ->assertDontSee('name="extra_initiative_count"', false);
    }
});

it('speichert nur NF, AN und KO und lehnt die anderen Kürzel ab', function () {
    $this->travelTo('2026-11-25');
    $intern = Intern::factory()->for($this->mentor, 'mentor')->for($this->intern->internshipType)
        ->create(['start_date' => '2026-11-02', 'end_date' => '2026-11-22']);

    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.daily-cards.store', $intern), ['observed_on' => '2026-11-03', 'self_tested_count' => '1'])
        ->assertSessionHasErrors(['self_tested_count' => 'Dieses Kürzel gibt es bei dieser Zielgruppe nicht.']);
    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.weekly-cards.store', $intern), ['week' => 3, 'extra_initiative_count' => 2])
        ->assertSessionHasErrors(['extra_initiative_count' => 'Dieses Kürzel gibt es bei dieser Zielgruppe nicht.']);

    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.daily-cards.store', $intern), ['observed_on' => '2026-11-03', 'needed_push_count' => '1'])
        ->assertSessionHasNoErrors();
    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.weekly-cards.store', $intern), ['week' => 3, 'talked_to_colleagues_count' => 2])
        ->assertSessionHasNoErrors();

    expect($intern->evaluation->dailyCards->sole())
        ->needed_push_count->toBe(1)
        ->asked_unprompted_count->toBe(0)
        ->and($intern->evaluation->weeklyCards->sole())
        ->talked_to_colleagues_count->toBe(2)
        ->asked_unprompted_count->toBe(0);
});

it('zeigt ohne Noten nur die drei Kürzel, keinen TE-Anteil und keinen Hinweis auf die Auszählung', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    DailyCard::factory()->for($evaluation)->count(2)->create();

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.observations', $this->intern))
        ->assertOk()
        ->assertSee('musste angeschoben werden')
        ->assertDontSee('vor der Fertigmeldung selbst getestet')
        ->assertSee('AN je Tag')
        ->assertDontSee('TE-Anteil')
        ->assertDontSee('Auszählung nicht belastbar');

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSee('AN je Tag')
        ->assertDontSee('TE-Anteil')
        ->assertDontSee('Auszählung nicht belastbar');
});
