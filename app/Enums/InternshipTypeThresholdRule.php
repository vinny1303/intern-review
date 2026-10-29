<?php

namespace App\Enums;

/**
 * Welche Schwellenregel für eine Zielgruppe gilt (Aufgabe S. 3, 08 S. 6, 10 S. 5).
 *
 * Die Bedingungen selbst und ihre Grenzwerte stehen in EvaluationResult. Hier steht nur,
 * welche der beiden Regeln eine Zielgruppe benutzt. So prüft der Code nie den Namen der Zielgruppe.
 */
enum InternshipTypeThresholdRule: string
{
    /** Azubi-Anwärter: fachlich ≥ 3 und keine 1 im Sachlichen */
    case Apprentice = 'apprentice';

    /** Festanstellung / Dual-Studium und Praxissemester: fachlich ≥ 3,5, eine 4 im Fachlichen, nirgends eine 1, persönlich ≥ 3 */
    case Employment = 'employment';

    /**
     * Bezeichnung für die Oberfläche.
     */
    public function label(): string
    {
        return match ($this) {
            self::Apprentice => 'Azubi-Regel',
            self::Employment => 'Festanstellungs-Regel',
        };
    }
}
