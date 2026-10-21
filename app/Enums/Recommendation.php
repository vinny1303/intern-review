<?php

namespace App\Enums;

/**
 * Empfehlung des Betreuers. Dieselben Werte nutzt auch der berechnete Vorschlag.
 */
enum Recommendation: string
{
    case Weiterverfolgen = 'weiterverfolgen';
    case Offen = 'offen';
    case NichtWeiterverfolgen = 'nicht_weiterverfolgen';

    /**
     * Bezeichnung für die Oberfläche.
     */
    public function label(): string
    {
        return match ($this) {
            self::Weiterverfolgen => 'weiterverfolgen',
            self::Offen => 'offen',
            self::NichtWeiterverfolgen => 'nicht weiterverfolgen',
        };
    }
}
