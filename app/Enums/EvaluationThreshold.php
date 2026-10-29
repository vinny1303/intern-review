<?php

namespace App\Enums;

/**
 * Ergebnis der Schwellenprüfung: Reichen die Noten für „weiterverfolgen“?
 *
 * Wird berechnet, nicht gespeichert, deshalb ohne Werte für die Datenbank.
 * „Leer“ (noch kein Schnitt fachlich) ist kein eigener Fall, sondern null.
 */
enum EvaluationThreshold
{
    case Met;
    case NotMet;
    case NotApplicable;

    /**
     * Bezeichnung für die Oberfläche, wie in der Excel.
     */
    public function label(): string
    {
        return match ($this) {
            self::Met => 'erfüllt',
            self::NotMet => 'nicht erfüllt',
            self::NotApplicable => 'entfällt',
        };
    }
}
