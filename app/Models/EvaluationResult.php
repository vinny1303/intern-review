<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Ramsey\Collection\Collection;

class EvaluationResult extends Model
{
    public function average(CriterionArea $area): ?float
    {
        $grades = $this->gradesIn($area);

        if ($grades->isEmpty()) {
            return null;
        }

        return round($frades->avg(), 2);
    }

    private function gradesIn(CriterionArea $area): Collection
    {
        return ($this>evaluation?->scores ?? new Collection)
            ->filter(fn (Score $score): bool => 
            $score->criterion->area === $area
            && $score->grade !== null)
    }

}
