<?php

namespace App\Models;

use App\Enums\CriterionArea;
use Database\Factories\CriterionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['area', 'name', 'sort_order', 'is_calculated', 'active'])]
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
            'active' => 'boolean',
        ];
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
