<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\InternshipDurationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['weeks'])]
class InternshipDuration extends Model
{
    /** @use HasFactory<InternshipDurationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weeks' => 'integer',
        ];
    }

    /**
     * Die Dauer als Text für die Anzeige, z. B. "1 Woche" oder "2 Wochen": $duration->label
     *
     * @return Attribute<string, never>
     */
    protected function label(): Attribute
    {
        return Attribute::get(fn (): string => $this->weeks.' '.($this->weeks === 1 ? 'Woche' : 'Wochen'));
    }

    /**
     * Der letzte Tag, wenn das Praktikum am angegebenen Tag beginnt: von + Dauer − 1 Tag.
     *
     * Beispiel: Montag, 14.09. + 2 Wochen ergibt Sonntag, 27.09.
     */
    public function lastDayFrom(CarbonInterface $startDate): CarbonInterface
    {
        return $startDate->copy()->addWeeks($this->weeks)->subDay();
    }

    /**
     * Die Praktikanten mit dieser Dauer.
     *
     * @return HasMany<Intern, $this>
     */
    public function interns(): HasMany
    {
        return $this->hasMany(Intern::class);
    }
}
