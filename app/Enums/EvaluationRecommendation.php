<?php

namespace App\Enums;

/**
 * Empfehlung des Betreuers. Dieselben Werte nutzt auch der berechnete Vorschlag.
 */
enum EvaluationRecommendation: string
{
    case Pursue = 'pursue';
    case Open = 'open';
    case DoNotPursue = 'do_not_pursue';

    /**
     * Bezeichnung für die Oberfläche.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pursue => 'weiterverfolgen',
            self::Open => 'offen',
            self::DoNotPursue => 'nicht weiterverfolgen',
        };
    }
}
