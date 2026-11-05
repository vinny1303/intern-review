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
     * Wie viele Tageskarten es höchstens gibt: je Arbeitstag in Woche 1 und 2 eine.
     *
     * Bei einer Woche T1 bis T5, ab zwei Wochen T1 bis T10. Ab Woche 3 folgen Wochenkarten.
     */
    public function maxDailyCards(): int
    {
        return min($this->weeks, 2) * 5;
    }

    /**
     * Die Wochen mit Wochenkarte: ab Woche 3 bis zum Ende, bei 3 Wochen also nur W3 (O18),
     * bei 9 Wochen W3 bis W9. Bei 1 und 2 Wochen keine.
     *
     * @return list<int>
     */
    public function weeklyCardWeeks(): array
    {
        if ($this->weeks < WeeklyCard::FIRST_WEEK) {
            return [];
        }

        return range(WeeklyCard::FIRST_WEEK, $this->weeks);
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
