<?php

namespace App\Policies;

use App\Enums\EvaluationStatus;
use App\Models\Intern;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Berechtigungen rund um Praktikanten (Konzept, Kapitel 4).
 *
 * Der Betreuer füllt die Bewertung seiner Praktikanten aus und schließt sie ab. Der Leiter legt Praktikanten an,
 * bearbeitet ihre Kopfdaten und gibt die Bewertung frei. Eine Person kann beides sein (O11).
 * Der Ablauf sperrt Schritt für Schritt (O26): in Arbeit, dann zur Prüfung (für den Betreuer und die Kopfdaten gesperrt),
 * dann freigegeben (für alle gesperrt).
 *
 * Laravel findet diese Policy automatisch über den Namen: InternPolicy gehört zu App\Models\Intern.
 */
class InternPolicy
{
    /**
     * Darf der Benutzer den Praktikanten und seine Bewertung sehen?
     *
     * Gleiche Regel wie in Dashboard und Matrix (Intern::visibleTo): der Betreuer oder der Leiter der Abteilung des Betreuers.
     */
    public function view(User $user, Intern $intern): bool
    {
        return Intern::visibleTo($user)->whereKey($intern->id)->exists();
    }

    /**
     * Darf der Benutzer Praktikanten anlegen?
     *
     * Regel: Nur ein Abteilungsleiter legt Praktikanten an (O2).
     */
    public function create(User $user): bool
    {
        return $user->isDepartmentHead();
    }

    /**
     * Darf der Benutzer die Bewertung des Praktikanten ausfüllen?
     *
     * Regel: Nur der eigene Betreuer, und nur solange die Bewertung in Arbeit ist (O26). Der Leiter sieht
     * fremde Bewertungen nur an, bearbeiten darf er nur, wo er selbst Betreuer ist (O3).
     * Ruft der Betreuer eine abgeschlossene Bewertung direkt über die Adresse auf, sieht er die Meldung.
     * Dafür gibt die Methode eine Response statt bool zurück.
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
     * Darf der Benutzer die Kopfdaten des Praktikanten bearbeiten (F2)?
     *
     * Regel: Nur der Leiter der Abteilung des Betreuers, wie beim Anlegen (O2), und nur solange die
     * Bewertung in Arbeit ist. Ist sie abgeschlossen, ist auch der Praktikant gesperrt (O7), sonst ließe sich
     * danach der Betreuer wechseln, und man sähe nicht mehr, wer bewertet hat.
     * Ohne Bewertung ist noch nichts abgeschlossen, dann darf er bearbeiten.
     */
    public function update(User $user, Intern $intern): bool
    {
        if (! $user->isDepartmentHead() || $intern->mentor->department_id !==
            $user->ledDepartment->id) {
            return false;
        }

        if ($intern->evaluation?->isLocked()) {
            return false;
        }

        return true;
    }

    /**
     * Darf der Benutzer die Bewertung freigeben, also die Endabnahme machen (O26)?
     *
     * Regel: Nur der Leiter der Abteilung des Betreuers, und nur solange die Bewertung zur Prüfung liegt.
     * Ist der Leiter selbst der Betreuer, gibt er seine eigene Bewertung frei (O11).
     * Zurückgeben an den Betreuer gibt es vorerst nicht (O26).
     */
    public function approve(User $user, Intern $intern): bool
    {
        // nur Abteilungsleiter dürfen freigeben
        if (! $user->isDepartmentHead()) {
            return false;
        }

        // nur wenn der Praktikant zur eigenen Abteilung gehört darf er freigeben
        if ($intern->mentor->department_id !== $user->ledDepartment->id) {
            return false;
        }

        // Evaluation muss bereit zur Endabnahme sein
        if ($intern->evaluation?->status !== EvaluationStatus::Submitted) {
            return false;
        }

        return true;
    }
}
