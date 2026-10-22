<?php

namespace App\Models;

use Database\Factories\InternFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'first_name',
    'last_name',
    'start_date',
    'end_date',
    'tasks',
    'tool',
    'internship_type_id',
    'mentor_id',
])]
class Intern extends Model
{
    /** @use HasFactory<InternFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * Vor- und Nachname zusammen, für die Anzeige: $intern->full_name
     *
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => "{$this->first_name} {$this->last_name}");
    }

    /**
     * Dauer des Praktikums in angefangenen Wochen, berechnet aus von und bis: $intern->duration_in_weeks
     *
     * Beide Tage zählen mit. Montag bis Freitag ergibt 1 Woche, 14.09. bis 25.09. ergibt 2 Wochen.
     *
     * @return Attribute<int, never>
     */
    protected function durationInWeeks(): Attribute
    {
        return Attribute::get(
            fn (): int => (int) ceil(($this->start_date->diffInDays($this->end_date) + 1) / 7),
        );
    }

    /**
     * Die Dauer als Text für die Anzeige, z. B. "1 Woche" oder "2 Wochen": $intern->duration_label
     *
     * @return Attribute<string, never>
     */
    protected function durationLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->duration_in_weeks.' '.($this->duration_in_weeks === 1 ? 'Woche' : 'Wochen'),
        );
    }

    /**
     * Schränkt die Abfrage auf die Praktikanten ein, die der Benutzer sehen darf.
     *
     * Ein Betreuer sieht seine eigenen Praktikanten, ein Abteilungsleiter alle
     * Praktikanten seiner Abteilung. Aufruf: Intern::visibleTo($user)->get()
     *
     * @param  Builder<Intern>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $department = $user->ledDepartment; // the department I lead, or null

        $query->where(function (Builder $query) use ($user, $department): void {
            $query->where('mentor_id', $user->id);

            if ($department !== null) {
                $query->orWhereHas('mentor', function (Builder $mentor) use ($department): void {
                    $mentor->where('department_id', $department->id);
                });
            }
        });
    }

    /**
     * Der Betreuer. Über ihn ergibt sich auch die Abteilung des Praktikanten.
     *
     * @return BelongsTo<User, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentor_id');
    }

    /**
     * Die Art des Praktikums (in der Excel "Zielgruppe"), die die Bewertungsregeln bestimmt.
     *
     * @return BelongsTo<InternshipType, $this>
     */
    public function internshipType(): BelongsTo
    {
        return $this->belongsTo(InternshipType::class);
    }

    /**
     * Die Bewertung des Praktikanten (höchstens eine).
     *
     * @return HasOne<Evaluation, $this>
     */
    public function evaluation(): HasOne
    {
        return $this->hasOne(Evaluation::class);
    }
}
