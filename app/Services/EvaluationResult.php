<?php

namespace App\Services;

use App\Enums\CriterionArea;
use App\Models\Evaluation;
use App\Models\Score;
use Illuminate\Support\Collection;

/**
 * Die Auswertung eines Bogens (Konzept, Kapitel 5, Auswertung).
 *
 * Alle Rechenregeln und Schwellenwerte stehen hier und nur hier. Gerechnet wird bei jedem
 * Aufruf aus den gespeicherten Noten, gespeichert wird nichts. So gibt es keine zweite Wahrheit:
 * Ändert sich eine Note, stimmt der Schnitt sofort.
 *
 * Erwartet die Noten samt Kriterium, also vorher evaluation.scores.criterion laden.
 */
class EvaluationResult
{
    /**
     * Farbgrenzen für Schnitte, wie in der Matrix der Excel: ab 3,5 grün, ab 3,0 gelb, darunter rot.
     */
    public const HIGHLIGHT_HIGH_FROM = 3.5;

    public const HIGHLIGHT_MEDIUM_FROM = 3.0;

    /**
     * @param  Evaluation|null  $evaluation  null, solange für den Praktikanten noch nichts erfasst ist
     */
    public function __construct(private ?Evaluation $evaluation) {}

    /**
     * Schnitt eines Bereichs: Mittel der gesetzten Noten, auf 2 Stellen gerundet.
     *
     * n.b. zählt nicht mit, vier Noten und ein n.b. ergeben also den Schnitt aus vier Noten.
     * Ist im Bereich keine Note gesetzt, ist der Schnitt null (leer), nicht 0.
     *
     * In der Excel, z. B. Schnitt fachlich: =IFERROR(ROUND(AVERAGE($W4:$AC4),2),"")
     * - AVERAGE($W4:$AC4) → gradesIn() holt die Noten des Bereichs, avg() bildet das Mittel
     * - ROUND(…, 2)       → round(…, 2)
     * - IFERROR(…, "")    → keine einzige Note im Bereich: null statt einer Zahl
     */
    public function average(CriterionArea $area): ?float
    {
        $grades = $this->gradesIn($area);

        if ($grades->isEmpty()) {
            return null;
        }

        return round($grades->avg(), 2);
    }

    public function notObservedCount(): int
    {
        return $this->scores()->filter(fn (Score $score): bool =>
        $score->not_observed)->count();    
    }

    public function gradeOneCount(): int
    {
        return $this->countGarde(1);
    }

    private function countGrade($grade): int
    {
        return $this->scores()->filter(fn (Score $score): bool =>
        $score->grade() === $grade);
    }

    public function countBest()

    /**
     * Die gesetzten Noten eines Bereichs. n.b. und noch offene Kriterien haben keine Note.
     *
     * Entspricht der Spaltenspanne in der Excel ($W4:$AC4 für fachlich). Bei uns gibt es keine
     * Spalten: Der Bereich steht am Kriterium, also werden die Noten danach gefiltert.
     *
     * @return Collection<int, int>
     */
    private function gradesIn(CriterionArea $area): Collection
    {
        return ($this->evaluation?->scores ?? new Collection)
            ->filter(fn (Score $score): bool => $score->criterion->area === $area && $score->grade !== null)
            ->pluck('grade');
    }
}
