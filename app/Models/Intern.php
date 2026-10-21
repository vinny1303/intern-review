<?php

namespace App\Models;

use Database\Factories\InternFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'name',
    'start_date',
    'end_date',
    'duration_weeks',
    'tasks',
    'tool',
    'target_group_id',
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
            'duration_weeks' => 'integer',
        ];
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
     * Die Zielgruppe, die die Bewertungsregeln bestimmt.
     *
     * @return BelongsTo<TargetGroup, $this>
     */
    public function targetGroup(): BelongsTo
    {
        return $this->belongsTo(TargetGroup::class);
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
