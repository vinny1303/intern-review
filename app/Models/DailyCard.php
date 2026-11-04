<?php

namespace App\Models;

use Database\Factories\DailyCardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'evaluation_id',
    'observed_on',
    'asked_unprompted_count',
    'self_tested_count',
    'needed_push_count',
    'talked_to_colleagues_count',
    'found_own_errors_count',
    'extra_initiative_count',
    'note',
])]
class DailyCard extends Model
{
    /** @use HasFactory<DailyCardFactory> */
    use HasFactory;

    /**
     * Die sechs Kürzel mit Bedeutung, in der Reihenfolge der Belegkarte.
     *
     * Jedes Kürzel wird je Tag nur angekreuzt, nicht gezählt (O15): 1 heißt „kam an diesem Tag vor“, 0 heißt nein.
     * Die Spalten heißen weiter *_count, sie zählen die Kreuze des Tages, also 0 oder 1. Damit ist die Summe
     * eines Kürzels über alle Karten die Zahl der Tage, an denen es vorkam.
     *
     * @var array<string, array{code: string, meaning: string}>
     */
    public const COUNT_FIELDS = [
        'asked_unprompted_count' => ['code' => 'NF', 'meaning' => 'von selbst nachgefragt'],
        'self_tested_count' => ['code' => 'TE', 'meaning' => 'vor der Fertigmeldung selbst getestet, Sonderfall benannt'],
        'needed_push_count' => ['code' => 'AN', 'meaning' => 'musste angeschoben werden'],
        'talked_to_colleagues_count' => ['code' => 'KO', 'meaning' => 'fachlich mit Kollegen geredet'],
        'found_own_errors_count' => ['code' => 'SF', 'meaning' => 'Fehler selbst gefunden, ohne Hinweis'],
        'extra_initiative_count' => ['code' => 'EI', 'meaning' => 'ergänzt oder verbessert, ohne dass es dran stand'],
    ];

    /**
     * Startwerte, passend zur Datenbank: Eine neue Tageskarte hat noch kein Kreuz.
     *
     * @var array<string, int>
     */
    protected $attributes = [
        'asked_unprompted_count' => 0,
        'self_tested_count' => 0,
        'needed_push_count' => 0,
        'talked_to_colleagues_count' => 0,
        'found_own_errors_count' => 0,
        'extra_initiative_count' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'observed_on' => 'date',
            'asked_unprompted_count' => 'integer',
            'self_tested_count' => 'integer',
            'needed_push_count' => 'integer',
            'talked_to_colleagues_count' => 'integer',
            'found_own_errors_count' => 'integer',
            'extra_initiative_count' => 'integer',
        ];
    }

    /**
     * Die Nummer der Karte, T1, T2, …: die wievielte Karte des Bogens, nach Datum sortiert (O31).
     *
     * Gespeichert wird sie nicht. Trägt der Betreuer einen früheren Tag nach, rücken die späteren
     * Karten einfach eine Nummer weiter. In Listen reicht die Zeilennummer, hier wird für eine
     * einzelne Karte gezählt, wie viele Karten bis zu ihrem Datum da sind.
     */
    public function dayNumber(): int
    {
        return self::where('evaluation_id', $this->evaluation_id)
            ->whereDate('observed_on', '<=', $this->observed_on)
            ->count();
    }

    /**
     * Der Bogen, zu dem die Tageskarte gehört.
     *
     * @return BelongsTo<Evaluation, $this>
     */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }
}
