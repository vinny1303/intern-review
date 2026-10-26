<?php

namespace App\Models;

use Database\Factories\InternshipTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'threshold_applies', 'max_not_observed_per_area', 'requires_end_date', 'has_calibration'])]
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
            'threshold_applies' => 'boolean',
            'max_not_observed_per_area' => 'integer',
            'requires_end_date' => 'boolean',
            'has_calibration' => 'boolean',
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
}
