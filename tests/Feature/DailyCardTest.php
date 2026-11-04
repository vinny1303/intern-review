<?php

use App\Models\DailyCard;
use App\Models\Evaluation;
use App\Models\Intern;
use Illuminate\Database\QueryException;

/*
 * Tageskarten der Belegkarte (Roadmap-Schritt 7, Teil 1: Datenmodell).
 * Eine Karte je Beobachtungstag, sie gehört zum Bogen wie die Einzelnoten.
 */

it('ordnet die Tageskarten dem Bogen zu, sortiert nach Datum', function () {
    $evaluation = Evaluation::factory()->create();
    DailyCard::factory()->for($evaluation)->create(['observed_on' => '2026-10-20']);
    DailyCard::factory()->for($evaluation)->create(['observed_on' => '2026-10-19']);

    expect($evaluation->dailyCards->map(fn (DailyCard $card): string => $card->observed_on->toDateString())->all())
        ->toBe(['2026-10-19', '2026-10-20']);
});

it('erlaubt jedes Datum nur einmal je Bogen', function () {
    $evaluation = Evaluation::factory()->create();
    DailyCard::factory()->for($evaluation)->create(['observed_on' => '2026-10-19']);

    DailyCard::factory()->for($evaluation)->create(['observed_on' => '2026-10-19']);
})->throws(QueryException::class);

it('löscht die Tageskarten mit dem Praktikanten und seinem Bogen', function () {
    $card = DailyCard::factory()->create();

    $card->evaluation->intern->delete();

    expect(DailyCard::count())->toBe(0);
});

it('legt für die Beispielzeile zehn Tageskarten mit den Summen aus der Excel an', function () {
    $this->seed();

    $cards = Intern::where('last_name', 'Praktikant')->sole()->evaluation->dailyCards;

    expect($cards)->toHaveCount(10)
        ->and($cards->sum('asked_unprompted_count'))->toBe(4)
        ->and($cards->sum('self_tested_count'))->toBe(6)
        ->and($cards->sum('needed_push_count'))->toBe(1)
        ->and($cards->sum('talked_to_colleagues_count'))->toBe(3)
        ->and($cards->sum('found_own_errors_count'))->toBe(2)
        ->and($cards->sum('extra_initiative_count'))->toBe(2)
        ->and($cards->first()->observed_on->toDateString())->toBe('2026-09-14')
        ->and($cards->last()->observed_on->toDateString())->toBe('2026-09-25');
});
