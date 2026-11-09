<?php

use App\Models\DailyCard;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\User;
use Database\Seeders\CriterionSeeder;
use Illuminate\Support\Carbon;

/*
 * Tageskarten auf der Seite Belegkarte (Roadmap-Schritt 7, Teil 2: Oberfläche).
 * Der Betreuer legt je Beobachtungstag eine Karte an, ändert oder löscht sie.
 * Die Nummer T1, T2, … vergibt die Anwendung.
 */

beforeEach(function () {
    $this->mentor = User::factory()->for(Department::factory())->create();
    $this->intern = internWithDuration($this->mentor, weeks: 2);
});

it('listet die Tageskarten nach Tag und bietet eine neue an', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    DailyCard::factory()->for($evaluation)->create(['observed_on' => '2026-10-20', 'note' => 'Hat nach dem Datenmodell gefragt.']);
    DailyCard::factory()->for($evaluation)->create(['observed_on' => '2026-10-19']);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.observations', $this->intern))
        ->assertOk()
        ->assertSeeInOrder(['T1', '19.10.2026', 'T2', '20.10.2026', 'Hat nach dem Datenmodell gefragt.'])
        ->assertSee(route('interns.evaluation.daily-cards.create', $this->intern));
});

it('lässt Tageskarten nur in Woche 1 und 2 zu, ab Woche 3 gilt die Wochenkarte', function () {
    $this->travelTo('2026-11-05');
    // 3 Wochen ab Montag, 05.10.: Woche 1 und 2 bis 18.10., W3 ab 19.10.
    $intern = internWithDuration($this->mentor, weeks: 3);
    $intern->update(['start_date' => '2026-10-05', 'end_date' => '2026-10-25']);

    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.daily-cards.store', $intern), ['observed_on' => '2026-10-19'])
        ->assertSessionHasErrors(['observed_on' => 'Tageskarten gibt es in Woche 1 und 2, also bis zum 18.10.2026. Ab Woche 3 gilt die Wochenkarte.']);

    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.daily-cards.store', $intern), ['observed_on' => '2026-10-16'])
        ->assertSessionHasNoErrors();
});

it('bietet vor dem ersten Tag des Praktikums noch keine Tageskarte an', function () {
    $this->travelTo('2026-11-05');
    $intern = Intern::factory()->for($this->mentor, 'mentor')->create(['start_date' => '2026-11-09']);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.observations', $intern))
        ->assertSee('Tageskarten gibt es ab dem 09.11.2026, dem ersten Tag des Praktikums.')
        ->assertDontSee(route('interns.evaluation.daily-cards.create', $intern));
});

it('zeigt unter den Tageskarten die Summen und die Auszählung', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    DailyCard::factory()->for($evaluation)->withoutObservations()
        ->create(['observed_on' => '2026-10-19', 'self_tested_count' => 1, 'needed_push_count' => 1]);
    DailyCard::factory()->for($evaluation)->withoutObservations()
        ->create(['observed_on' => '2026-10-20', 'needed_push_count' => 1]);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.observations', $this->intern))
        ->assertSeeInOrder(['Summe', '0', '1', '2', '0', '0', '0'])
        ->assertSeeInOrder(['Auszählung', 'Beobachtungstage', '2', 'TE-Anteil', '50 %', 'AN je Tag', '1,00']);
});

it('zeigt ohne Tageskarten 0 Beobachtungstage und leere Anteile', function () {
    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.observations', $this->intern))
        ->assertOk()
        ->assertSeeInOrder(['Beobachtungstage', '0', 'TE-Anteil', '–', 'AN je Tag', '–']);
});

it('legt die erste Tageskarte samt Bogen an und zählt leere Felder als 0', function () {
    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.daily-cards.store', $this->intern), [
            'observed_on' => '2026-10-19',
            'asked_unprompted_count' => '1',
            'note' => 'Hat von sich aus nachgefragt.',
        ])
        ->assertRedirect(route('interns.evaluation.observations', $this->intern))
        ->assertSessionHas('status', 'Tageskarte T1 gespeichert.');

    $dailyCard = $this->intern->evaluation->dailyCards->sole();

    expect($dailyCard->dayNumber())->toBe(1)
        ->and($dailyCard->observed_on->toDateString())->toBe('2026-10-19')
        ->and($dailyCard->asked_unprompted_count)->toBe(1)
        ->and($dailyCard->self_tested_count)->toBe(0)
        ->and($dailyCard->needed_push_count)->toBe(0);
});

it('nummeriert die Tageskarten nach dem Datum, auch nach einem nachgetragenen Tag (O31)', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    DailyCard::factory()->for($evaluation)->create(['observed_on' => '2026-10-19']);
    DailyCard::factory()->for($evaluation)->create(['observed_on' => '2026-10-21']);

    // der 20.10. wird nachgetragen und ist damit T2, der 21.10. rückt auf T3
    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.daily-cards.store', $this->intern), ['observed_on' => '2026-10-20'])
        ->assertSessionHas('status', 'Tageskarte T2 gespeichert.');

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.observations', $this->intern))
        ->assertSeeInOrder(['T1', '19.10.2026', 'T2', '20.10.2026', 'T3', '21.10.2026']);
});

it('rückt nach dem Löschen einer Karte die späteren eine Nummer vor', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    $first = DailyCard::factory()->for($evaluation)->create(['observed_on' => '2026-10-19']);
    $second = DailyCard::factory()->for($evaluation)->create(['observed_on' => '2026-10-20']);

    $this->actingAs($this->mentor)
        ->delete(route('interns.evaluation.daily-cards.destroy', [$this->intern, $first]))
        ->assertSessionHas('status', 'Tageskarte T1 gelöscht.');

    expect($second->dayNumber())->toBe(1);
});

it('nimmt nur ein Datum im Zeitraum des Praktikums an', function (?string $observedOn, string $message) {
    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.daily-cards.store', $this->intern), ['observed_on' => $observedOn])
        ->assertSessionHasErrors(['observed_on' => $message]);

    expect(DailyCard::count())->toBe(0);
})->with([
    'ohne Datum' => [null, 'Bitte das Datum eingeben.'],
    'vor dem Beginn' => ['2026-10-18', 'Das Datum muss im Praktikum liegen, also ab dem 19.10.2026.'],
    'nach dem Ende' => ['2026-11-02', 'Das Datum muss im Praktikum liegen, also bis zum 01.11.2026.'],
]);

it('lässt keine Tageskarte am Wochenende zu', function (string $observedOn) {
    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.daily-cards.store', $this->intern), ['observed_on' => $observedOn])
        ->assertSessionHasErrors(['observed_on' => 'Tageskarten gibt es nur von Montag bis Freitag.']);

    expect(DailyCard::count())->toBe(0);
})->with([
    'Samstag' => '2026-10-24',
    'Sonntag' => '2026-10-25',
]);

it('nimmt Tageskarten für heute und frühere Tage an, aber nicht für die Zukunft (O37)', function () {
    $this->travelTo('2026-10-21');
    $url = route('interns.evaluation.daily-cards.store', $this->intern);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.daily-cards.create', $this->intern))
        ->assertSee('max="2026-10-21"', false);

    $this->actingAs($this->mentor)
        ->post($url, ['observed_on' => '2026-10-22'])
        ->assertSessionHasErrors(['observed_on' => 'Für einen Tag in der Zukunft gibt es noch keine Tageskarte.']);

    $this->actingAs($this->mentor)->post($url, ['observed_on' => '2026-10-21'])->assertSessionHasNoErrors();
    $this->actingAs($this->mentor)->post($url, ['observed_on' => '2026-10-19'])->assertSessionHasNoErrors();

    expect(DailyCard::count())->toBe(2);
});

it('kreuzt jedes Kürzel je Tag nur an, statt es zu zählen (O15)', function () {
    $this->travelTo('2026-10-21');
    $url = route('interns.evaluation.daily-cards.store', $this->intern);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.daily-cards.create', $this->intern))
        ->assertSee('type="checkbox" name="self_tested_count" value="1"', false)
        ->assertSee('type="checkbox" name="needed_push_count" value="1"', false)
        ->assertDontSee('type="number"', false);

    $this->actingAs($this->mentor)
        ->post($url, ['observed_on' => '2026-10-19', 'needed_push_count' => '2'])
        ->assertSessionHasErrors(['needed_push_count' => 'Jedes Kürzel wird je Tag nur angekreuzt, nicht gezählt.']);

    // angekreuzt ist 1, nicht angekreuzt wird gar nicht mitgeschickt und ist 0, also nein
    $this->actingAs($this->mentor)->post($url, ['observed_on' => '2026-10-19', 'self_tested_count' => '1'])->assertSessionHasNoErrors();
    $this->actingAs($this->mentor)->post($url, ['observed_on' => '2026-10-20'])->assertSessionHasNoErrors();

    expect(DailyCard::orderBy('observed_on')->pluck('self_tested_count')->all())->toBe([1, 0]);
});

it('lässt je Datum nur eine Tageskarte zu', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    $firstCard = DailyCard::factory()->for($evaluation)->create(['observed_on' => '2026-10-19']);

    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.daily-cards.store', $this->intern), ['observed_on' => '2026-10-19'])
        ->assertSessionHasErrors(['observed_on' => 'Für diesen Tag gibt es schon die Tageskarte T1.']);

    // Die eigene Karte mit ihrem Datum zu speichern, ist kein doppelter Tag
    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.daily-cards.update', [$this->intern, $firstCard]), ['observed_on' => '2026-10-19'])
        ->assertSessionHasNoErrors();
});

it('nimmt je Kürzel nur angekreuzt oder nicht an', function () {
    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.daily-cards.store', $this->intern), [
            'observed_on' => '2026-10-19',
            'needed_push_count' => '-1',
            'talked_to_colleagues_count' => '1.5',
        ])
        ->assertSessionHasErrors([
            'needed_push_count' => 'Jedes Kürzel wird je Tag nur angekreuzt, nicht gezählt.',
            'talked_to_colleagues_count' => 'Jedes Kürzel wird je Tag nur angekreuzt, nicht gezählt.',
        ]);
});

it('bietet bei einer Woche nur T1 bis T5 an', function () {
    $intern = internWithDuration($this->mentor, weeks: 1);
    $evaluation = Evaluation::factory()->for($intern)->create();

    foreach (range(1, 5) as $dayNumber) {
        DailyCard::factory()->for($evaluation)->create(['observed_on' => $intern->start_date->copy()->addDays($dayNumber - 1)]);
    }

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.observations', $intern))
        ->assertSee('Alle 5 Tageskarten sind angelegt.')
        ->assertDontSee(route('interns.evaluation.daily-cards.create', $intern));

    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.daily-cards.store', $intern), ['observed_on' => $intern->start_date->copy()->addDays(5)->toDateString()])
        ->assertSessionHasErrors(['observed_on' => 'Es sind schon alle 5 Tageskarten angelegt.']);

    expect($evaluation->dailyCards()->count())->toBe(5);
});

it('belegt das Datum mit heute vor, wenn heute ein Werktag im Praktikum ist', function (string $today, string $expectedValue) {
    $this->travelTo($today);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.daily-cards.create', $this->intern))
        ->assertOk()
        ->assertSee('Neue Tageskarte')
        ->assertSee('value="'.$expectedValue.'"', false);
})->with([
    'heute im Praktikum' => ['2026-10-21', '2026-10-21'],
    'heute Samstag, dafür gibt es keine Karte' => ['2026-10-24', ''],
    'Praktikum vorbei' => ['2026-11-10', ''],
]);

it('ändert eine Tageskarte, die Nummer folgt dem neuen Datum', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    DailyCard::factory()->for($evaluation)->create(['observed_on' => '2026-10-21']);
    $dailyCard = DailyCard::factory()->for($evaluation)->withoutObservations()->create(['observed_on' => '2026-10-20']);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.daily-cards.edit', [$this->intern, $dailyCard]))
        ->assertOk()
        ->assertSee('Tageskarte T1 bearbeiten');

    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.daily-cards.update', [$this->intern, $dailyCard]), [
            'observed_on' => '2026-10-23',
            'found_own_errors_count' => '1',
            'note' => 'Hat einen eigenen Fehler gefunden.',
        ])
        ->assertSessionHas('status', 'Tageskarte T2 gespeichert.');

    $dailyCard->refresh();

    expect($dailyCard->dayNumber())->toBe(2)
        ->and($dailyCard->observed_on->toDateString())->toBe('2026-10-23')
        ->and($dailyCard->found_own_errors_count)->toBe(1)
        ->and($dailyCard->note)->toBe('Hat einen eigenen Fehler gefunden.');
});

it('löscht eine Tageskarte', function () {
    $dailyCard = DailyCard::factory()->for(Evaluation::factory()->for($this->intern))->create();

    $this->actingAs($this->mentor)
        ->delete(route('interns.evaluation.daily-cards.destroy', [$this->intern, $dailyCard]))
        ->assertRedirect(route('interns.evaluation.observations', $this->intern))
        ->assertSessionHas('status', 'Tageskarte T1 gelöscht.');

    expect(DailyCard::count())->toBe(0);
});

it('findet unter der Adresse des eigenen Praktikanten keine fremde Tageskarte', function () {
    $otherIntern = internWithDuration(User::factory()->for($this->mentor->department)->create(), weeks: 2);
    $foreignCard = DailyCard::factory()->for(Evaluation::factory()->for($otherIntern))->create();

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.daily-cards.edit', [$this->intern, $foreignCard]))
        ->assertNotFound();

    $this->actingAs($this->mentor)
        ->delete(route('interns.evaluation.daily-cards.destroy', [$this->intern, $foreignCard]))
        ->assertNotFound();

    expect($foreignCard->fresh())->not->toBeNull();
});

it('lässt einen anderen Betreuer keine Tageskarte anlegen, ändern oder löschen', function () {
    $dailyCard = DailyCard::factory()->for(Evaluation::factory()->for($this->intern))->create(['observed_on' => '2026-10-19']);
    $otherMentor = User::factory()->for($this->mentor->department)->create();

    $this->actingAs($otherMentor)
        ->post(route('interns.evaluation.daily-cards.store', $this->intern), ['observed_on' => '2026-10-20'])
        ->assertForbidden();

    $this->actingAs($otherMentor)
        ->put(route('interns.evaluation.daily-cards.update', [$this->intern, $dailyCard]), ['observed_on' => '2026-10-20'])
        ->assertForbidden();

    $this->actingAs($otherMentor)
        ->delete(route('interns.evaluation.daily-cards.destroy', [$this->intern, $dailyCard]))
        ->assertForbidden();

    expect($dailyCard->fresh()->observed_on->toDateString())->toBe('2026-10-19')
        ->and(DailyCard::count())->toBe(1);
});

/**
 * Ein Praktikant des Betreuers, ab Montag, 19.10.2026, so viele Wochen lang (bis = von + Wochen − 1 Tag).
 * Bei 2 Wochen endet er am Sonntag, 01.11.2026.
 */
function internWithDuration(User $mentor, int $weeks): Intern
{
    return Intern::factory()
        ->for($mentor, 'mentor')
        ->create(['start_date' => '2026-10-19', 'end_date' => Carbon::parse('2026-10-19')->addWeeks($weeks)->subDay()]);
}

/*
 * Auszählung nicht belastbar (O20): Unter 4 Beobachtungstagen zählen die Noten aus der Belegkarte als n.b.
 */

it('sagt unter 4 Beobachtungstagen, dass die Auszählung nicht belastbar ist', function () {
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    DailyCard::factory()->for($evaluation)->count(3)->create();

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.observations', $this->intern))
        ->assertSeeInOrder(['Beobachtungstage', '3', 'Auszählung nicht belastbar, mindestens 4 Beobachtungstage nötig']);

    DailyCard::factory()->for($evaluation)->create();

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.observations', $this->intern))
        ->assertDontSee('Auszählung nicht belastbar');
});

it('markiert auf der Seite Einzelnoten die Kriterien, die bis dahin als n.b. zählen', function () {
    $this->seed(CriterionSeeder::class);
    $evaluation = Evaluation::factory()->for($this->intern)->create();
    DailyCard::factory()->for($evaluation)->count(2)->create();

    $response = $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.scores', $this->intern))
        ->assertSee('Auszählung nicht belastbar: erst 2 von mindestens')
        ->assertSeeInOrder(['Nachfragen', 'zählt als n.b.', 'Sorgfalt']);

    // die sechs Kriterien aus der Belegkarte, nicht mehr
    expect(substr_count($response->getContent(), 'zählt als n.b.'))->toBe(6);
});

it('zeigt auf der Seite Einzelnoten neben den Kriterien die Zahl aus der Belegkarte', function () {
    $this->seed(CriterionSeeder::class);
    $evaluation = Evaluation::factory()->for($this->intern)->create();

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.scores', $this->intern))
        ->assertSeeInOrder(['Eigeninitiative', 'EI', 'noch keine Tageskarte']);

    DailyCard::factory()->for($evaluation)->withoutObservations()->create(['observed_on' => '2026-10-19', 'extra_initiative_count' => 1]);
    DailyCard::factory()->for($evaluation)->withoutObservations()->create(['observed_on' => '2026-10-20', 'found_own_errors_count' => 1]);

    $response = $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.scores', $this->intern))
        ->assertSeeInOrder(['Code-Verständnis', 'SF', 'an 1 von 2 Tagen', '(stützend)', 'Projekt-Verständnis'])
        ->assertSeeInOrder(['Eigeninitiative', 'EI', 'an 1 von 2 Tagen', 'Selbstständigkeit', 'AN', 'an 0 von 2 Tagen', 'Sorgfalt']);

    // sieben Kriterien haben ein Kürzel, Sorgfalt und die übrigen nicht
    expect(substr_count($response->getContent(), 'von 2 Tagen'))->toBe(7);
});
