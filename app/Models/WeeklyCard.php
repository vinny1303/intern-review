<?php

namespace App\Models;

use Database\Factories\WeeklyCardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'evaluation_id',
    'week',
    'asked_unprompted_count',
    'self_tested_count',
    'needed_push_count',
    'talked_to_colleagues_count',
    'found_own_errors_count',
    'extra_initiative_count',
    'note',
    'closed_tickets_count',
    'review_f_count',
    'review_t_count',
    'review_a_count',
    'review_d_count',
    'review_s_count',
    'review_w_count',
])]
class WeeklyCard extends Model
{
    /** @use HasFactory<WeeklyCardFactory> */
    use HasFactory;

    /**
     * Ab dieser Woche gibt es Wochenkarten, davor Tageskarten (09, S. 2).
     */
    public const FIRST_WEEK = 3;

    /**
     * Höchstwert je Kürzel: an wie vielen Tagen der Woche es vorkam.
     */
    public const MAX_DAYS_PER_WEEK = 5;

    /**
     * Die Reviewbefunde je Woche, nur beim Praxissemester (09, S. 2). Was D und S bedeuten, steht
     * in Dokument 26, das fehlt (O17). Erklärt ist dort, wohin sie in der Maske gehen.
     *
     * @var array<string, array{code: string, meaning: string}>
     */
    public const REVIEW_FIELDS = [
        'review_f_count' => ['code' => 'F', 'meaning' => 'geht in Testverhalten und Code-Verständnis ein'],
        'review_t_count' => ['code' => 'T', 'meaning' => 'geht in Testverhalten und Code-Verständnis ein'],
        'review_a_count' => ['code' => 'A', 'meaning' => 'Aufbau'],
        'review_d_count' => ['code' => 'D', 'meaning' => 'Bedeutung offen (O17)'],
        'review_s_count' => ['code' => 'S', 'meaning' => 'Bedeutung offen (O17)'],
        'review_w_count' => ['code' => 'W', 'meaning' => 'wiederholt, geht in Umgang mit Rückmeldung ein'],
    ];

    /**
     * Startwerte, passend zur Datenbank: Eine neue Wochenkarte hat noch keine Tage.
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
            'week' => 'integer',
            'asked_unprompted_count' => 'integer',
            'self_tested_count' => 'integer',
            'needed_push_count' => 'integer',
            'talked_to_colleagues_count' => 'integer',
            'found_own_errors_count' => 'integer',
            'extra_initiative_count' => 'integer',
            'closed_tickets_count' => 'integer',
            'review_f_count' => 'integer',
            'review_t_count' => 'integer',
            'review_a_count' => 'integer',
            'review_d_count' => 'integer',
            'review_s_count' => 'integer',
            'review_w_count' => 'integer',
        ];
    }

    /**
     * Der Bogen, zu dem die Wochenkarte gehört.
     *
     * @return BelongsTo<Evaluation, $this>
     */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }
}
