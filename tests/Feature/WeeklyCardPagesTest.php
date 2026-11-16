<?php

use App\Enums\EvaluationStatus;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\InternshipType;
use App\Models\User;
use App\Models\WeeklyCard;
use Illuminate\Support\Carbon;

/*
 * Wochenkarten auf der Seite Belegkarte (Roadmap-Schritt 14; 09, S. 3).
 * Ab Woche 3 eine Karte je Woche, je Kürzel 0 bis 5 Tage. Beim Praxissemester dazu Tickets und Reviewbefunde.
 */

beforeEach(function () {
    $this->travelTo('2026-11-05');
    $this->mentor = User::factory()->for(Department::factory())->create();
    // Praxissemester über 9 Wochen ab Montag, 28.09.: W3 ab 12.10., W6 ab 02.11., W7 erst ab 09.11.
    $this->intern = internForWeeklyCards($this->mentor, weeks: 9, internshipType: InternshipType::factory()->withReviewFindings()->create());
    $this->evaluation = Evaluation::factory()->for($this->intern)->create();
});

it('listet die Wochenkarten mit Tickets und Reviewbefunden', function () {
    WeeklyCard::factory()->for($this->evaluation)->withReviewFindings()->create(['week' => 4, 'note' => 'Hat Rückmeldung zum Aufbau umgesetzt.']);
    WeeklyCard::factory()->for($this->evaluation)->withReviewFindings()->create(['week' => 3]);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.observations', $this->intern))
        ->assertOk()
        ->assertSeeInOrder(['Wochenkarten', 'Tickets', 'F', 'W', 'W3', 'W4', 'Hat Rückmeldung zum Aufbau umgesetzt.'])
        ->assertSee('Gelesen wird die Bewegung, nicht die Summe')
        ->assertSee(route('interns.evaluation.weekly-cards.create', $this->intern));
});

it('legt eine Wochenkarte an', function () {
    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.weekly-cards.store', $this->intern), [
            'week' => 5,
            'self_tested_count' => 4,
            'needed_push_count' => 1,
            'note' => 'Testet inzwischen selbst.',
            'closed_tickets_count' => 3,
            'review_f_count' => 2,
            'review_w_count' => 0,
        ])
        ->assertRedirect(route('interns.evaluation.observations', $this->intern))
        ->assertSessionHas('status', 'Wochenkarte W5 gespeichert.');

    expect($this->evaluation->weeklyCards()->sole())
        ->week->toBe(5)
        ->self_tested_count->toBe(4)
        ->asked_unprompted_count->toBe(0)
        ->closed_tickets_count->toBe(3)
        ->review_f_count->toBe(2)
        ->review_t_count->toBeNull();
});

it('bietet nur Wochen an, die schon begonnen haben und noch keine Karte haben', function () {
    WeeklyCard::factory()->for($this->evaluation)->create(['week' => 3]);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.weekly-cards.create', $this->intern))
        ->assertSeeInOrder(['W4 (ab 19.10.2026)', 'W5 (ab 26.10.2026)', 'W6 (ab 02.11.2026)'])
        ->assertDontSee('W3 (ab')
        ->assertDontSee('W7 (ab');
});

it('lehnt eine Woche ab, die es nicht gibt, die noch nicht begonnen hat oder schon eine Karte hat', function (int $week, string $message) {
    WeeklyCard::factory()->for($this->evaluation)->create(['week' => 3]);

    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.weekly-cards.store', $this->intern), ['week' => $week])
        ->assertSessionHasErrors(['week' => $message]);
})->with([
    'Woche 2 hat Tageskarten' => [2, 'Diese Woche hat bei diesem Praktikum keine Wochenkarte.'],
    'nach dem Praktikum' => [10, 'Diese Woche hat bei diesem Praktikum keine Wochenkarte.'],
    'in der Zukunft' => [7, 'Für W7 gibt es noch keine Wochenkarte, die Woche beginnt erst am 09.11.2026.'],
    'schon da' => [3, 'Für W3 gibt es schon eine Wochenkarte.'],
]);

it('lässt je Kürzel höchstens 5 Tage der Woche zu', function () {
    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.weekly-cards.store', $this->intern), ['week' => 3, 'self_tested_count' => 6])
        ->assertSessionHasErrors(['self_tested_count' => 'Je Kürzel höchstens an 5 Tagen der Woche, also 0 bis 5.']);
});

it('hat für Tickets und Reviewbefunde eine eigene Meldung zur Höchstzahl', function () {
    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.weekly-cards.store', $this->intern), ['week' => 3, 'closed_tickets_count' => 1000, 'review_w_count' => 1000])
        ->assertSessionHasErrors([
            'closed_tickets_count' => 'Bitte eine Zahl von 0 bis 999 eintragen.',
            'review_w_count' => 'Bitte eine Zahl von 0 bis 999 eintragen.',
        ]);
});

it('hat ohne Praxissemester nur die Kürzel, keine Tickets und Reviewbefunde', function () {
    // 3 Wochen: 10 Tageskarten und eine Wochenkarte W3 (O18)
    $intern = internForWeeklyCards($this->mentor, weeks: 3, internshipType: InternshipType::factory()->create());

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.weekly-cards.create', $intern))
        ->assertSee('W3 (ab 12.10.2026)')
        ->assertDontSee('Reviewbefunde');

    $this->actingAs($this->mentor)
        ->post(route('interns.evaluation.weekly-cards.store', $intern), ['week' => 3, 'closed_tickets_count' => 2])
        ->assertSessionHasErrors(['closed_tickets_count' => 'Tickets und Reviewbefunde gibt es nur beim Praxissemester.']);
});

it('hat bei Praktika bis 2 Wochen keine Wochenkarten', function () {
    $intern = internForWeeklyCards($this->mentor, weeks: 2, internshipType: InternshipType::factory()->create());

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.observations', $intern))
        ->assertDontSee('Wochenkarte');

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.weekly-cards.create', $intern))
        ->assertNotFound();
});

it('ändert und löscht eine Wochenkarte', function () {
    $weeklyCard = WeeklyCard::factory()->for($this->evaluation)->create(['week' => 4, 'extra_initiative_count' => 0]);

    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.weekly-cards.update', [$this->intern, $weeklyCard]), ['week' => 4, 'extra_initiative_count' => 2])
        ->assertSessionHas('status', 'Wochenkarte W4 gespeichert.');
    expect($weeklyCard->fresh()->extra_initiative_count)->toBe(2);

    $this->actingAs($this->mentor)
        ->delete(route('interns.evaluation.weekly-cards.destroy', [$this->intern, $weeklyCard]))
        ->assertSessionHas('status', 'Wochenkarte W4 gelöscht.');
    expect(WeeklyCard::count())->toBe(0);
});

it('öffnet eine Wochenkarte zum Ändern mit ihrer Woche und den gespeicherten Werten', function () {
    $weeklyCard = WeeklyCard::factory()->for($this->evaluation)->create(['week' => 4, 'note' => 'Testet inzwischen selbst.']);

    // W4 hat schon eine Karte, beim Ändern der eigenen Karte steht sie trotzdem zur Auswahl
    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.weekly-cards.edit', [$this->intern, $weeklyCard]))
        ->assertOk()
        ->assertSee('Wochenkarte W4 bearbeiten')
        ->assertSee('<option value="4" selected>', false)
        ->assertSee('Testet inzwischen selbst.')
        ->assertSee(route('interns.evaluation.weekly-cards.update', [$this->intern, $weeklyCard]));
});

it('zeigt auf der Übersicht, wie viele Wochenkarten schon da sind', function () {
    WeeklyCard::factory()->for($this->evaluation)->count(2)->sequence(['week' => 3], ['week' => 4])->create();

    // 9 Wochen: höchstens 10 Tageskarten (Woche 1 und 2) und eine Wochenkarte je Woche von W3 bis W9
    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.show', $this->intern))
        ->assertSee('0 von 10 Tageskarten · 2 von 7 Wochenkarten');
});

it('findet unter der Adresse des eigenen Praktikanten keine fremde Wochenkarte', function () {
    $foreignCard = WeeklyCard::factory()->create(['week' => 3]);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.weekly-cards.edit', [$this->intern, $foreignCard]))
        ->assertNotFound();
});

it('sperrt die Wochenkarten, sobald die Bewertung abgeschlossen ist', function () {
    $weeklyCard = WeeklyCard::factory()->for($this->evaluation)->create(['week' => 3]);
    $this->evaluation->update(['status' => EvaluationStatus::Submitted]);

    $this->actingAs($this->mentor)
        ->put(route('interns.evaluation.weekly-cards.update', [$this->intern, $weeklyCard]), ['week' => 3])
        ->assertForbidden();
});

it('zeigt auf der Seite Einzelnoten die Reviewbefunde je Woche mit den passenden Kriterien', function () {
    WeeklyCard::factory()->for($this->evaluation)->withReviewFindings()->create(['week' => 3, 'review_f_count' => 4, 'review_t_count' => 3, 'review_w_count' => 1]);
    WeeklyCard::factory()->for($this->evaluation)->withReviewFindings()->create(['week' => 4, 'review_f_count' => 2, 'review_t_count' => null, 'review_w_count' => 0]);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.scores', $this->intern))
        ->assertOk()
        ->assertSeeInOrder([
            'Reviewbefunde je Woche',
            'F', 'W3: 4 – W4: 2', '→ Testverhalten, Code-Verständnis',
            'T', 'W3: 3 – W4: ?', '→ Testverhalten, Code-Verständnis',
            'W', 'W3: 1 – W4: 0', '→ Umgang mit Rückmeldung',
            'Fachlich',
        ]);
});

it('zeigt die Reviewbefunde je Woche nur beim Praxissemester und erst mit Wochenkarten', function () {
    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.scores', $this->intern))
        ->assertOk()
        ->assertDontSee('Reviewbefunde je Woche');

    $intern = internForWeeklyCards($this->mentor, weeks: 9, internshipType: InternshipType::factory()->create());
    WeeklyCard::factory()->for(Evaluation::factory()->for($intern))->create(['week' => 3]);

    $this->actingAs($this->mentor)
        ->get(route('interns.evaluation.scores', $intern))
        ->assertOk()
        ->assertDontSee('Reviewbefunde je Woche');
});

/**
 * Ein Praktikant ab Montag, 28.09.2026, so viele Wochen lang (bis = von + Wochen − 1 Tag), mit der angegebenen Zielgruppe.
 */
function internForWeeklyCards(User $mentor, int $weeks, InternshipType $internshipType): Intern
{
    return Intern::factory()
        ->for($mentor, 'mentor')
        ->for($internshipType)
        ->create(['start_date' => '2026-09-28', 'end_date' => Carbon::parse('2026-09-28')->addWeeks($weeks)->subDay()]);
}
