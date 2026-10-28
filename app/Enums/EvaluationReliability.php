<?php

namespace App\Enums;

/**
 * Ergebnis von „Belastbar?“: Wurde genug beobachtet, damit man den Schnitten trauen kann?
 *
 * Wird berechnet, nicht gespeichert, deshalb ohne Werte für die Datenbank.
 * „Leer“ (noch nichts eingetragen) ist kein eigener Fall, sondern null.
 */
enum EvaluationReliability
{
    case Reliable;
    case NotReliable;
    case NotApplicable;

    /**
     * Bezeichnung für die Oberfläche, wie in der Excel.
     */
    public function label(): string
    {
        return match ($this) {
            self::Reliable => 'ja',
            self::NotReliable => 'nicht belastbar',
            self::NotApplicable => 'entfällt',
        };
    }
}
