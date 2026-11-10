<?php

namespace App\Enums;

/**
 * Kurzbogen bei Zielgruppen ohne Noten (08, S. 6 f.): „Hat er nachgefragt, wenn er hing?“
 */
enum EvaluationAskedWhenStuck: string
{
    case Yes = 'yes';
    case OnlyWhenPrompted = 'only_when_prompted';
    case No = 'no';

    /**
     * Bezeichnung für die Oberfläche, wie im Kurzbogen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Yes => 'ja',
            self::OnlyWhenPrompted => 'nur auf Ansprache',
            self::No => 'nein',
        };
    }
}
