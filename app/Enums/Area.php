<?php

namespace App\Enums;

/**
 * Bereich eines Kriteriums. Je Bereich wird ein eigener Schnitt berechnet.
 */
enum Area: string
{
    case Fachlich = 'fachlich';
    case Sachlich = 'sachlich';
    case Persoenlich = 'persoenlich';

    /**
     * Bezeichnung für die Oberfläche.
     */
    public function label(): string
    {
        return match ($this) {
            self::Fachlich => 'Fachlich',
            self::Sachlich => 'Sachlich',
            self::Persoenlich => 'Persönlich',
        };
    }
}
