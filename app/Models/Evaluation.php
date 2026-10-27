<?php

namespace App\Models;

use App\Enums\EvaluationRecommendation;
use Database\Factories\EvaluationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'intern_id',
    'observation_days',
    'asked_unprompted_count',
    'self_tested_count',
    'needed_push_count',
    'talked_to_colleagues_count',
    'found_own_errors_count',
    'extra_initiative_count',
    'found_error_obvious',
    'found_error_edge_case',
    'found_error_illogical',
    'recommendation',
    'justification',
    'final_review_date',
])]
class Evaluation extends Model
{
    /** @use HasFactory<EvaluationFactory> */
    use HasFactory;

    /**
     * Startwerte, passend zur Datenbank: Die Belegkarte beginnt bei 0 (nichts gezählt).
     *
     * @var array<string, int>
     */
    protected $attributes = [
        'observation_days' => 0,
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
            'observation_days' => 'integer',
            'asked_unprompted_count' => 'integer',
            'self_tested_count' => 'integer',
            'needed_push_count' => 'integer',
            'talked_to_colleagues_count' => 'integer',
            'found_own_errors_count' => 'integer',
            'extra_initiative_count' => 'integer',
            'found_error_obvious' => 'boolean',
            'found_error_edge_case' => 'boolean',
            'found_error_illogical' => 'boolean',
            'recommendation' => EvaluationRecommendation::class,
            'final_review_date' => 'date',
        ];
    }

    /**
     * Der bewertete Praktikant.
     *
     * @return BelongsTo<Intern, $this>
     */
    public function intern(): BelongsTo
    {
        return $this->belongsTo(Intern::class);
    }

    /**
     * Die Tageskarten der Belegkarte, nach Tag sortiert (T1, T2, …).
     *
     * @return HasMany<DailyCard, $this>
     */
    public function dailyCards(): HasMany
    {
        return $this->hasMany(DailyCard::class)->orderBy('day_number');
    }

    /**
     * Die Einzelnoten, eine je Kriterium.
     *
     * @return HasMany<Score, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }
}
