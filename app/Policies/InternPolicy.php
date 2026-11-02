<?php

namespace App\Policies;

use App\Models\Intern;
use App\Models\User;
use Illuminate\Auth\Access\Response;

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
     * Regel: Nur der eigene Betreuer (O3), und nur solange die Bewertung in Arbeit ist.
     * Ist sie abgeschlossen, ist sie für ihn gesperrt (O26). Die Meldung erscheint, wenn er die Adresse direkt aufruft.
     */
    public function evaluate(User $user, Intern $intern): Response
    {
        if ($intern->mentor_id !== $user->id) {
            return Response::deny();
        }

        if ($intern->evaluation?->isLocked()) {
            return Response::deny('Diese Bewertung ist abgeschlossen und kann nicht mehr bearbeitet werden.');
        }

        return Response::allow();
    }

    /**
     * Darf der Benutzer die Bewertung freigeben, also die Endabnahme machen (O26)?
     *
     * Regel: Nur der Leiter der Abteilung des Betreuers, und nur solange die Bewertung zur Prüfung liegt.
     * Ist der Leiter selbst der Betreuer, gibt er seine eigene Bewertung frei (O11).
     */
    public function approve(User $user, Intern $intern): bool
    {
        // Gerüst: Bis die Regel steht, darf niemand freigeben. Kein throw wie sonst, weil die Übersicht
        // bei jedem Aufruf fragt, ob sie den Button „Freigeben“ zeigt. Sie würde sonst abstürzen.
        // Hinweise:
        // - Abteilung des Praktikanten = Abteilung seines Betreuers: $intern->mentor->department, ihr Leiter: ->head_id.
        // - Zur Prüfung: $intern->evaluation?->status === EvaluationStatus::Submitted (das ?, falls es noch keine Bewertung gibt).
        //   Dafür oben use App\Enums\EvaluationStatus; ergänzen.
        return false;
    }
}
