<?php

namespace App\Policies;

use App\Models\Intern;
use App\Models\User;

/**
 * Berechtigungen rund um Praktikanten (Konzept, Kapitel 4).
 *
 * Laravel findet diese Policy automatisch über den Namen: InternPolicy gehört zu App\Models\Intern.
 */
class InternPolicy
{
    /**
     * Darf der Benutzer den Praktikanten und seine Bewertung sehen?
     *
     * Gleiche Regel wie in der Liste: Betreuer oder Leiter der Abteilung des Betreuers.
     */
    public function view(User $user, Intern $intern): bool
    {
        return Intern::visibleTo($user)->whereKey($intern->id)->exists();
    }

    /**
     * Darf der Benutzer Praktikanten anlegen?
     *
     * Regel: Nur ein Abteilungsleiter legt Praktikanten an.
     */
    public function create(User $user): bool
    {
        return $user->isDepartmentHead();
    }

    /**
     * Darf der Benutzer die Bewertung des Praktikanten ausfüllen?
     *
     * Regel: Nur der eigene Betreuer. Ob auch der Abteilungsleiter darf, ist offen (O3).
     */
    public function evaluate(User $user, Intern $intern): bool
    {
        return $intern->mentor_id === $user->id;
    }
}
