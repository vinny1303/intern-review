<?php

namespace App\Enums;

/**
 * Kurzbogen bei Zielgruppen ohne Noten (08, S. 6 f.): „Hat er selbst getippt?“
 */
enum EvaluationSelfTyping: string
{
    case Throughout = 'throughout';
    case Mostly = 'mostly';
    case Rarely = 'rarely';

    /**
     * Bezeichnung für die Oberfläche, wie im Kurzbogen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Throughout => 'durchgehend',
            self::Mostly => 'überwiegend',
            self::Rarely => 'kaum',
        };
    }
}
