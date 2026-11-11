<?php

namespace App\Models;

use App\Enums\EvaluationAskedWhenStuck;
use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationSelfTyping;
use App\Enums\EvaluationStatus;
use Database\Factories\EvaluationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'intern_id',
    'found_error_obvious',
    'found_error_edge_case',
    'found_error_illogical',
    'recommendation',
    'justification',
    'self_typing',
    'asked_when_stuck',
    'tried_beyond_task',
    'ai_use_detected',
    'ai_switched_to',
    'final_review_date',
    'status',
    'submitted_at',
])]
class Evaluation extends Model
{
    /** @use HasFactory<EvaluationFactory> */
    use HasFactory;

    /**
     * Die Fragen des Kurzbogens bei Zielgruppen ohne Noten (08, S. 6 f.; O42), ohne „umgeschwenkt auf“.
     * Danach zählt die Übersicht, wie viele beantwortet sind (EvaluationController::decisionStatus).
     */
    public const SHORT_FORM_QUESTIONS = ['self_typing', 'asked_when_stuck', 'tried_beyond_task', 'ai_use_detected'];

    /**
     * Startwert, passend zur Datenbank: Eine neue Bewertung ist in Arbeit.
     *
     * @var array<string, string>
     */
    protected $attributes = [
        'status' => 'in_progress',
    ];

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
            'self_typing' => EvaluationSelfTyping::class,
            'asked_when_stuck' => EvaluationAskedWhenStuck::class,
            'tried_beyond_task' => 'boolean',
            'ai_use_detected' => 'boolean',
            'final_review_date' => 'date',
            'status' => EvaluationStatus::class,
            'submitted_at' => 'date',
        ];
    }

    /**
     * Ist die Bewertung abgeschlossen (zur Prüfung oder freigegeben)? Dann darf der Betreuer nichts mehr ändern (O26).
     */
    public function isLocked(): bool
    {
        return $this->status !== EvaluationStatus::InProgress;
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
     * Die Tageskarten der Belegkarte, nach Datum sortiert. Die Reihenfolge ergibt die Nummern T1, T2, … (O31).
     *
     * @return HasMany<DailyCard, $this>
     */
    public function dailyCards(): HasMany
    {
        return $this->hasMany(DailyCard::class)->orderBy('observed_on');
    }

    /**
     * Die Wochenkarten der Belegkarte (ab W3), nach Woche sortiert.
     *
     * @return HasMany<WeeklyCard, $this>
     */
    public function weeklyCards(): HasMany
    {
        return $this->hasMany(WeeklyCard::class)->orderBy('week');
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

    /**
     * Die erreichten Etappen (Kurzbogen, 08 S. 6 f.), nach S1, S2, … sortiert.
     *
     * Den Tag, an dem eine Etappe erreicht wurde, gibt $milestone->pivot->reached_on, als Datum (ReachedMilestone).
     * Speichern mit sync(): [Etappe-id => ['reached_on' => Datum], …]. Was nicht in der Liste steht, ist danach nicht mehr erreicht.
     *
     * @return BelongsToMany<Milestone, $this, ReachedMilestone>
     */
    public function milestones(): BelongsToMany
    {
        return $this->belongsToMany(Milestone::class)
            ->using(ReachedMilestone::class)
            ->withPivot('reached_on')
            ->withTimestamps()
            ->orderBy('sort_order');
    }
}
