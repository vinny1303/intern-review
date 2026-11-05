<?php

namespace App\Models;

use App\Enums\CriterionArea;
use Database\Factories\CriterionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['area', 'name', 'sort_order', 'is_calculated', 'based_on_observations', 'observation_field', 'active'])]
class Criterion extends Model
{
    /** @use HasFactory<CriterionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'area' => CriterionArea::class,
            'sort_order' => 'integer',
            'is_calculated' => 'boolean',
            'based_on_observations' => 'boolean',
            'active' => 'boolean',
        ];
    }

    /**
     * Nur die Kriterien, die von Hand bewertet werden: aktiv und nicht berechnet (also ohne Prüfblick).
     *
     * @param  Builder<Criterion>  $query
     */
    #[Scope]
    protected function gradable(Builder $query): void
    {
        $query->where('active', true)->where('is_calculated', false);
    }

    /**
     * Das berechnete Kriterium, also der Prüfblick. Er füllt sich aus dem Eichteil und lässt sich überschreiben.
     *
     * @param  Builder<Criterion>  $query
     */
    #[Scope]
    protected function calculated(Builder $query): void
    {
        $query->where('active', true)->where('is_calculated', true);
    }

    /**
     * Die Einzelnoten, die zu diesem Kriterium vergeben wurden.
     *
     * @return HasMany<Score, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }
}
