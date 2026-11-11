<?php

namespace App\Models;

use App\Enums\InternshipTypeThresholdRule;
use Database\Factories\InternshipTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'is_graded', 'threshold_rule', 'max_not_observed_per_area', 'has_calibration', 'has_review_findings', 'min_weekly_cards', 'min_weeks'])]
class InternshipType extends Model
{
    /** @use HasFactory<InternshipTypeFactory> */
    use HasFactory;

    /**
     * Die Kürzel der Belegkarte im Kurzbogen für Zielgruppen ohne Noten (08, S. 6 f.: „Aus der Belegkarte:
     * AN-Summe … KO-Summe … NF-Summe“). Festgehalten wird dort nur, „was ohne Fachkenntnis beobachtbar ist“.
     */
    public const SHORT_FORM_CODES = ['NF', 'AN', 'KO'];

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
            'min_weeks' => 'integer',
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

    /**
     * Die Kürzel der Belegkarte für diese Zielgruppe, Spalte => Kürzel und Bedeutung wie DailyCard::COUNT_FIELDS.
     * Mit Noten alle sechs, ohne Noten nur NF, AN und KO (SHORT_FORM_CODES).
     *
     * Danach richten sich die Formulare der Tages- und Wochenkarte, die Seite Belegkarte und die Prüfung beim Speichern.
     *
     * @return array<string, array{code: string, meaning: string}>
     */
    public function observationFields(): array
    {
        if ($this->is_graded) {
            return DailyCard::COUNT_FIELDS;
        }

        return collect(DailyCard::COUNT_FIELDS)
            ->filter(fn (array $countField): bool => in_array($countField['code'], self::SHORT_FORM_CODES, true))
            ->all();
    }
}
