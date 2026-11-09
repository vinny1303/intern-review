<?php

namespace App\Models;

use App\Services\EvaluationResult;
use Carbon\CarbonInterface;
use Database\Factories\InternFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'first_name',
    'last_name',
    'start_date',
    'end_date',
    'internship_duration_id',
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
        $department = $user->ledDepartment; // die Abteilung die ich leite, oder null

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
     * Die gewählte Dauer, z. B. 2 Wochen. Daraus ergibt sich "bis", außer beim Praxissemester.
     *
     * @return BelongsTo<InternshipDuration, $this>
     */
    public function internshipDuration(): BelongsTo
    {
        return $this->belongsTo(InternshipDuration::class);
    }

    /**
     * Die Auswertung des Bogens, berechnet aus den gespeicherten Noten.
     *
     * Vorher internshipType und evaluation.scores.criterion laden, sonst wird je Note einzeln nachgeladen.
     */
    public function evaluationResult(): EvaluationResult
    {
        return new EvaluationResult($this->evaluation, $this->internshipType);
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

    /**
     * Der erste Tag einer Praktikumswoche: Woche 1 beginnt am Tag „von“, Woche 3 also zwei Wochen danach.
     */
    public function weekStartsOn(int $week): CarbonInterface
    {
        return $this->start_date->copy()->addWeeks($week - 1);
    }

    /**
     * Der letzte Tag, für den es eine Tageskarte geben kann: Tageskarten gelten in Woche 1 und 2,
     * ab Woche 3 die Wochenkarte (09, S. 3; O18, O23). Bei kürzeren Praktika das Ende des Praktikums.
     */
    public function lastDailyCardDay(): CarbonInterface
    {
        return $this->end_date->copy()->min($this->weekStartsOn(WeeklyCard::FIRST_WEEK)->subDay());
    }

    /**
     * Die Tageskarten aus der Bewertung des Praktikanten, über die Bewertung hinweg.
     *
     * Damit findet Laravel in den Routen eine Tageskarte nur unter den Karten dieses Praktikanten.
     *
     * @return HasManyThrough<DailyCard, Evaluation, $this>
     */
    public function dailyCards(): HasManyThrough
    {
        return $this->hasManyThrough(DailyCard::class, Evaluation::class);
    }

    /**
     * Die Wochenkarten aus der Bewertung des Praktikanten.
     *
     * Damit findet Laravel in den Routen eine Wochenkarte nur unter den Karten dieses Praktikanten.
     *
     * @return HasManyThrough<WeeklyCard, Evaluation, $this>
     */
    public function weeklyCards(): HasManyThrough
    {
        return $this->hasManyThrough(WeeklyCard::class, Evaluation::class);
    }
}
