<?php

namespace App\Enums;

/**
 * Empfehlung des Betreuers und berechneter Vorschlag.
 *
 * „offen“ gibt es nur als Vorschlag: der Grenzfall, in dem das System weder ja noch nein sagt.
 * Als Empfehlung heißt „offen“ noch nicht entschieden (O32). Dann bleibt die Empfehlung leer (null),
 * so gibt es für „noch nicht entschieden“ nur einen Wert.
 */
enum EvaluationRecommendation: string
{
    case Pursue = 'pursue';
    case Open = 'open';
    case DoNotPursue = 'do_not_pursue';

    /**
     * Was der Betreuer als Empfehlung wählen und speichern kann (O32).
     *
     * @return list<self>
     */
    public static function decisions(): array
    {
        return [self::Pursue, self::DoNotPursue];
    }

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
