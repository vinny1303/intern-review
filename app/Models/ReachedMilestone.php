<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Eine erreichte Etappe: welche Bewertung, welche Etappe, an welchem Tag (Tabelle evaluation_milestone).
 *
 * Eine eigene Klasse nur, damit reached_on als Datum ankommt und nicht als Text.
 * Erreichbar über $milestone->pivot, wenn die Etappe über Evaluation::milestones() geladen wurde.
 */
class ReachedMilestone extends Pivot
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reached_on' => 'date',
        ];
    }
}
