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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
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
