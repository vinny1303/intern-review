<?php

namespace App\Policies;

use App\Models\User;

/**
 * Berechtigungen rund um Praktikanten (Konzept, Kapitel 4).
 *
 * Laravel findet diese Policy automatisch über den Namen: InternPolicy gehört zu App\Models\Intern.
 */
class InternPolicy
{
    /**
     * Darf der Benutzer Praktikanten anlegen?
     *
     * Regel: Nur ein Abteilungsleiter legt Praktikanten an.
     */
    public function create(User $user): bool
    {
        // TODO Teil 1: true für Abteilungsleiter, sonst false.
        // Tipp: Die Beziehung aus dem User-Model, die du schon in visibleTo() benutzt hast.
        return false;
    }
}
