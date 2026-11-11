<?php

use App\Enums\CriterionArea;
use App\Enums\EvaluationAskedWhenStuck;
use App\Enums\EvaluationSelfTyping;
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

it('schließt ohne Empfehlung ab, sobald Kurzbogen und Beobachtung ausgefüllt sind', function () {
    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.submit', $this->intern), [
            'self_typing' => 'throughout',
            'asked_when_stuck' => 'yes',
            'tried_beyond_task' => '1',
            'ai_use_detected' => '0',
            'justification' => 'Interessiert. Versteht schnell. Fragt viel nach.',
        ])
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

it('zeigt auf der Übersicht, wie viele Fragen des Kurzbogens beantwortet sind und ob die Beobachtung eingetragen ist', function () {
    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSee('0 von 4 Fragen beantwortet')
        ->assertDontSee('noch nicht entschieden');

    $evaluation = Evaluation::factory()->for($this->intern)->create([
        'self_typing' => EvaluationSelfTyping::Mostly,
        'ai_use_detected' => false,
        'justification' => 'Interessiert. Versteht schnell. Fragt viel nach.',
    ]);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSee('2 von 4 Fragen beantwortet · Beobachtung eingetragen');

    $evaluation->update(['asked_when_stuck' => EvaluationAskedWhenStuck::Yes, 'tried_beyond_task' => true]);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSee('4 von 4 Fragen beantwortet · Beobachtung eingetragen');
})->todo();

it('zeigt Kurzbogen und Beobachtung auf der Übersicht erst nach dem Abschließen, und auch nach dem Freigeben', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->withShortForm()->create();

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSee('Kurzbogen und Beobachtung stehen hier, sobald der Betreuer abgeschlossen hat.')
        ->assertDontSee('Selbst getippt');

    $evaluation->update(['status' => EvaluationStatus::Approved, 'submitted_at' => today(), 'final_review_date' => today()]);

    foreach ([$this->mentor, $this->mentor->department->head] as $user) {
        $this->actingAs($user)
            ->get(route('interns.evaluation.show', $this->intern))
            ->assertDontSee('Freigeben')
            ->assertSeeInOrder([
                'Auswertung', 'Kurzbogen',
                'Selbst getippt', 'überwiegend',
                'KI-Nutzung festgestellt', 'ja, umgeschwenkt auf: Aufgabe ohne Vorlage',
                'Beobachtung:', 'Interessiert, fragt viel.',
            ]);
    }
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

/*
 * Kurzbogen auf der Seite Entscheidung (08, S. 6 f.; O42): AN, KO und NF aus der Belegkarte, die Fragen zur Beobachtung, die drei Sätze.
 * Zum Abschließen sind die Fragen Pflicht, „umgeschwenkt auf“ nur bei festgestellter KI-Nutzung.
 */

it('zeigt auf der Seite Entscheidung den Kurzbogen mit den Summen aus der Belegkarte', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    DailyCard::factory()->for($evaluation)->withoutObservations()->create(['needed_push_count' => 1, 'asked_unprompted_count' => 1]);
    DailyCard::factory()->for($evaluation)->withoutObservations()->create(['needed_push_count' => 1]);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.decision', $this->intern))
        ->assertOk()
        ->assertSee('Kurzbogen')
        ->assertSeeInOrder(['Aus der Belegkarte:', 'AN 2 an 2 Tagen', 'KO 0', 'NF 1'])
        ->assertSeeInOrder(['Selbst getippt?', 'durchgehend', 'überwiegend', 'kaum'])
        ->assertSeeInOrder(['Nachgefragt, wenn es hing?', 'ja', 'nur auf Ansprache', 'nein'])
        ->assertSee('Ausprobiert, was nicht in der Aufgabe stand?')
        ->assertSeeInOrder(['KI-Nutzung festgestellt?', 'umgeschwenkt auf'])
        ->assertSee('Beobachtung');
});

it('zeigt gespeicherte Antworten des Kurzbogens als gewählt', function () {
    Evaluation::factory()->for($this->intern)->withShortForm()->create();

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.decision', $this->intern))
        ->assertSee('value="mostly" checked', false)
        ->assertSee('value="only_when_prompted" checked', false)
        ->assertSee('name="tried_beyond_task" value="1" checked', false)
        ->assertSee('name="ai_use_detected" value="1" checked', false)
        ->assertSee('value="Aufgabe ohne Vorlage"', false);
});

it('hat den Kurzbogen nur bei Zielgruppen ohne Noten', function () {
    $graded = Intern::factory()->for($this->mentor, 'mentor')->create();

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.decision', $graded))
        ->assertSee('Deine Entscheidung')
        ->assertDontSee('Selbst getippt?');
});

it('zeigt dem Leiter bei der Endabnahme die Antworten des Kurzbogens', function () {
    Evaluation::factory()->for($this->intern)->withShortForm()->create(['status' => EvaluationStatus::Submitted, 'submitted_at' => today()]);

    $this->actingAs($this->mentor->department->head)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSeeInOrder([
            'Endabnahme',
            'Selbst getippt', 'überwiegend',
            'Nachgefragt, wenn es hing', 'nur auf Ansprache',
            'Ausprobiert, was nicht in der Aufgabe stand', 'ja',
            'KI-Nutzung festgestellt', 'ja, umgeschwenkt auf: Aufgabe ohne Vorlage',
            'Beobachtung',
        ]);
});

it('speichert die Antworten des Kurzbogens, leer heißt noch offen', function () {
    $answers = [
        'self_typing' => 'mostly',
        'asked_when_stuck' => 'only_when_prompted',
        'tried_beyond_task' => '0',
        'ai_use_detected' => '1',
        'ai_switched_to' => 'Aufgabe ohne Vorlage',
        'justification' => 'Interessiert. Versteht schnell. Ruhig.',
    ];

    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.decision.update', $this->intern), $answers)
        ->assertSessionHasNoErrors();

    expect($this->intern->fresh()->evaluation)
        ->self_typing->toBe(EvaluationSelfTyping::Mostly)
        ->asked_when_stuck->toBe(EvaluationAskedWhenStuck::OnlyWhenPrompted)
        ->tried_beyond_task->toBeFalse()
        ->ai_use_detected->toBeTrue()
        ->ai_switched_to->toBe('Aufgabe ohne Vorlage');

    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.decision.update', $this->intern), [...$answers, 'self_typing' => '', 'tried_beyond_task' => ''])
        ->assertSessionHasNoErrors();

    expect($this->intern->fresh()->evaluation)
        ->self_typing->toBeNull()
        ->tried_beyond_task->toBeNull();
});

it('lehnt ungültige Antworten des Kurzbogens ab', function () {
    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.decision.update', $this->intern), ['self_typing' => 'manchmal', 'ai_use_detected' => 'vielleicht'])
        ->assertSessionHasErrors([
            'self_typing' => 'Bitte eine der vorgegebenen Antworten wählen.',
            'ai_use_detected' => 'Bitte ja oder nein wählen.',
        ]);
});

it('lehnt den Kurzbogen bei Zielgruppen mit Noten ab', function () {
    $graded = Intern::factory()->for($this->mentor, 'mentor')->create();

    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.decision.update', $graded), ['self_typing' => 'mostly'])
        ->assertSessionHasErrors(['self_typing' => 'Den Kurzbogen gibt es nur bei Zielgruppen ohne Noten.']);
});

it('verlangt zum Abschließen alle vier Fragen zur Beobachtung', function () {
    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.submit', $this->intern), ['justification' => 'Interessiert. Versteht schnell. Ruhig.', 'confirmed' => '1'])
        ->assertSessionHasErrors([
            'self_typing' => 'Zum Abschließen bitte alle Fragen zur Beobachtung beantworten.',
            'asked_when_stuck' => 'Zum Abschließen bitte alle Fragen zur Beobachtung beantworten.',
            'tried_beyond_task' => 'Zum Abschließen bitte alle Fragen zur Beobachtung beantworten.',
            'ai_use_detected' => 'Zum Abschließen bitte alle Fragen zur Beobachtung beantworten.',
        ]);

    expect($this->intern->fresh()->evaluation?->status)->not->toBe(EvaluationStatus::Submitted);
});

it('verlangt zum Abschließen bei KI-Nutzung, worauf umgeschwenkt wurde', function (string $aiUseDetected, string $aiSwitchedTo, bool $expectsError) {
    $response = $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.submit', $this->intern), [
            'self_typing' => 'mostly',
            'asked_when_stuck' => 'yes',
            'tried_beyond_task' => '0',
            'ai_use_detected' => $aiUseDetected,
            'ai_switched_to' => $aiSwitchedTo,
            'justification' => 'Interessiert. Versteht schnell. Ruhig.',
            'confirmed' => '1',
        ]);

    if ($expectsError) {
        $response->assertSessionHasErrors(['ai_switched_to' => 'Bei KI-Nutzung bitte eintragen, worauf umgeschwenkt wurde.']);
    } else {
        $response->assertSessionHasNoErrors();
    }
})->with([
    'KI ja, nichts eingetragen' => ['1', '', true],
    'KI ja, eingetragen' => ['1', 'Aufgabe ohne Vorlage', false],
    'KI nein, nichts eingetragen' => ['0', '', false],
]);
