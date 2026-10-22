<?php

namespace App\Enums;

/**
 * Bereich eines Kriteriums. Je Bereich wird ein eigener Schnitt berechnet.
 */
enum CriterionArea: string
{
    case Technical = 'technical';
    case WorkHabits = 'work_habits';
    case Personal = 'personal';

    /**
     * Bezeichnung für die Oberfläche.
     */
    public function label(): string
    {
        return match ($this) {
            self::Technical => 'Fachlich',
            self::WorkHabits => 'Sachlich',
            self::Personal => 'Persönlich',
        };
    }
}
