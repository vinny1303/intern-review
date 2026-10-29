<?php

namespace App\Enums;

/**
 * Wo eine Bewertung im Ablauf steht (O26): in Arbeit → zur Prüfung → freigegeben.
 *
 * Nur „in Arbeit“ darf der Betreuer bearbeiten. Mit „Bewertung abschließen“ geht sie zur Prüfung
 * an den Leiter, mit „Freigeben“ ist die Endabnahme gemacht.
 */
enum EvaluationStatus: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Approved = 'approved';

    /**
     * Bezeichnung für die Oberfläche.
     */
    public function label(): string
    {
        return match ($this) {
            self::InProgress => 'in Arbeit',
            self::Submitted => 'zur Prüfung',
            self::Approved => 'freigegeben',
        };
    }
}
