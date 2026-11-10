<?php

namespace App\Models;

use App\Enums\InternshipTypeThresholdRule;
use Database\Factories\InternshipTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'is_graded', 'threshold_rule', 'max_not_observed_per_area', 'has_calibration', 'has_review_findings', 'min_weekly_cards'])]
class InternshipType extends Model
{
    /** @use HasFactory<InternshipTypeFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_graded' => 'boolean',
            'threshold_rule' => InternshipTypeThresholdRule::class,
            'max_not_observed_per_area' => 'integer',
            'has_calibration' => 'boolean',
            'has_review_findings' => 'boolean',
            'min_weekly_cards' => 'integer',
        ];
    }

    /**
     * Die Praktikanten dieser Zielgruppe.
     *
     * @return HasMany<Intern, $this>
     */
    public function interns(): HasMany
    {
        return $this->hasMany(Intern::class);
    }

    /**
     * Die Etappen aus dem Kurzbogen, nach S1, S2, … sortiert. Leer bei Zielgruppen ohne Etappen,
     * dann gibt es für ihre Praktikanten keine Seite Etappen (O41).
     *
     * @return HasMany<Milestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('sort_order');
    }

    public function observationFields(): array
    {
        if ($this->is_graded) {
            return DailyCard::COUNT_FIELDS;
        }

        return collect(DailyCard::COUNT_FIELDS)
            ->filter(fn (array $countField): bool => in_array($countField['code'], ['NF', 'AN', 'KO'], true))
            ->all();
    }
}
