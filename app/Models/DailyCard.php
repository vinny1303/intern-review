<?php

namespace App\Models;

use Database\Factories\DailyCardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'evaluation_id',
    'day_number',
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
     * Die sechs Zählspalten mit Kürzel, Bedeutung und Höchstwert je Tag, in der Reihenfolge der Belegkarte.
     *
     * Die meisten Kürzel zählen Striche, Mehrfachnennung erlaubt. TE wird je Tag nur angekreuzt (O15):
     * Höchstwert 1, also ja oder nein. Formular, Prüfung und Liste richten sich nach "max".
     *
     * @var array<string, array{code: string, meaning: string, max: int}>
     */
    public const COUNT_FIELDS = [
        'asked_unprompted_count' => ['code' => 'NF', 'meaning' => 'von selbst nachgefragt', 'max' => 255],
        'self_tested_count' => ['code' => 'TE', 'meaning' => 'vor der Fertigmeldung selbst getestet, Sonderfall benannt', 'max' => 1],
        'needed_push_count' => ['code' => 'AN', 'meaning' => 'musste angeschoben werden', 'max' => 255],
        'talked_to_colleagues_count' => ['code' => 'KO', 'meaning' => 'fachlich mit Kollegen geredet', 'max' => 255],
        'found_own_errors_count' => ['code' => 'SF', 'meaning' => 'Fehler selbst gefunden, ohne Hinweis', 'max' => 255],
        'extra_initiative_count' => ['code' => 'EI', 'meaning' => 'ergänzt oder verbessert, ohne dass es dran stand', 'max' => 255],
    ];

    /**
     * Startwerte, passend zur Datenbank: Eine neue Tageskarte hat noch keine Striche.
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
            'day_number' => 'integer',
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
     * Der Bogen, zu dem die Tageskarte gehört.
     *
     * @return BelongsTo<Evaluation, $this>
     */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }
}
