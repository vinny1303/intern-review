<?php

namespace App\Services;

use App\Enums\CriterionArea;
use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationReliability;
use App\Enums\EvaluationThreshold;
use App\Enums\InternshipTypeThresholdRule;
use App\Models\Criterion;
use App\Models\DailyCard;
use App\Models\Evaluation;
use App\Models\InternshipType;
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
 * Für die Auszählung der Belegkarte zusätzlich evaluation.dailyCards.
 * Die Zielgruppe entscheidet mit, welche Regeln gelten (z. B. ob es einen Eichteil gibt).
 *
 * Aufbau in der Reihenfolge, in der die Werte aufeinander aufbauen: Belegkarte, Eichteil und Prüfblick,
 * Schnitte und Zähler, Belastbar?/Schwelle/Vorschlag, zuletzt die gemeinsame Grundlage (scores()).
 * Je Abschnitt stehen erst die öffentlichen Methoden, darunter ihre Hilfsmethoden.
 */
class EvaluationResult
{
    /**
     * Farbgrenzen für Schnitte, wie in der Matrix der Excel: ab 3,5 grün, ab 3,0 gelb, darunter rot.
     */
    public const HIGHLIGHT_HIGH_FROM = 3.5;

    public const HIGHLIGHT_MEDIUM_FROM = 3.0;

    /**
     * Schwelle, Azubi-Regel: Mindestschnitt fachlich.
     */
    public const APPRENTICE_MIN_TECHNICAL_AVERAGE = 3.0;

    /**
     * Schwelle, Festanstellungs-Regel: Mindestschnitt fachlich und persönlich.
     */
    public const EMPLOYMENT_MIN_TECHNICAL_AVERAGE = 3.5;

    public const EMPLOYMENT_MIN_PERSONAL_AVERAGE = 3.0;

    /**
     * Vorschlag: Ist die Schwelle nicht erfüllt, gibt es ab diesem Schnitt fachlich „offen“, darunter „nicht weiterverfolgen“.
     */
    public const PROPOSAL_OPEN_MIN_TECHNICAL_AVERAGE = 2.5;

    /**
     * @param  Evaluation|null  $evaluation  null, solange für den Praktikanten noch nichts erfasst ist
     * @param  InternshipType  $internshipType  die Zielgruppe des Praktikanten
     */
    public function __construct(private ?Evaluation $evaluation, private InternshipType $internshipType) {}

    // --- Belegkarte: Beobachtungstage, Summen, TE-Anteil, AN je Tag ---

    /**
     * Beobachtungstage: Anzahl der Tageskarten.
     *
     * Später kommen 5 je Wochenkarte dazu (O16, Roadmap-Schritt 14). Ohne Bewertung oder ohne Karten 0.
     * Geteilt wird erst in den Anteilen, die fangen die 0 selbst ab.
     *
     * In der Excel von Hand eingetragen (Spalte J), keine Formel.
     */
    public function observationDays(): int
    {
        return $this->dailyCards()->count();
    }

    /**
     * Summe eines Kürzels über alle Tageskarten, z. B. observationSum('needed_push_count') für AN.
     *
     * Erlaubt sind die Spalten aus DailyCard::COUNT_FIELDS. Ohne Karten 0.
     *
     * In der Excel von Hand eingetragen (Spalten K bis P, also NF bis EI), keine Formel.
     */
    public function observationSum(string $countField): int
    {
        return $this->dailyCards()->sum($countField);
    }

    /**
     * TE-Anteil: Tage mit TE ÷ Beobachtungstage, als Anteil von 0 bis 1 (0,6 heißt 60 %).
     *
     * Vorläufig (O15) zählen die Tage mit mindestens einem TE, nicht die Striche. Sonst könnte der
     * Anteil über 100 % liegen. Bei 0 Beobachtungstagen null (leer), damit nicht durch 0 geteilt wird.
     * Nicht gerundet, wie in der Excel. Gerundet wird erst in der Anzeige.
     *
     * In der Excel: =IF(OR($J4="",$L4=""),"",$L4/$J4)
     * - $J4 sind die Beobachtungstage   → observationDays()
     * - $L4 ist dort die Summe der TE-Striche, bei uns die Zahl der Tage mit TE (O15)
     * - steht in $J4 eine 0, zeigt die Excel #DIV/0!, bei uns ist es null
     */
    public function selfTestedShare(): ?float
    {
        $observationDays = $this->observationDays();

        // ohne Beobachtungstage gibt es keinen Anteil
        // es würde eine Division durch 0 entstehen
        if ($observationDays === 0) {
            return null;
        }

        // Filter weil nur Tage mit TE gezählt werden statt Striche bei TE
        // sonst gäbe es Anteile von über 100 Prozent
        $daysWithSelfTest = $this->dailyCards()
            ->filter(fn (DailyCard $card): bool => $card->self_tested_count > 0)
            ->count();

        return $daysWithSelfTest / $observationDays;
    }

    /**
     * AN je Tag: Summe AN ÷ Beobachtungstage, auf 2 Stellen gerundet.
     *
     * Hier zählen die Striche, nicht die Tage. Bei 0 Beobachtungstagen null (leer), damit nicht
     * durch 0 geteilt wird.
     *
     * In der Excel: =IF(OR($J4="",$M4=""),"",ROUND($M4/$J4,2))
     * - $J4 sind die Beobachtungstage   → observationDays()
     * - $M4 ist die Summe AN            → observationSum('needed_push_count')
     * - ROUND(…, 2)                     → round(…, 2)
     * - steht in $J4 eine 0, zeigt die Excel #DIV/0!, bei uns ist es null
     */
    public function neededPushPerDay(): ?float
    {
        $observationDays = $this->observationDays();

        if ($observationDays === 0) {
            return null;
        }

        // hier wird die Anzahl von AN gebraucht
        // für Durchschnitt AN pro Tag
        return round($this->observationSum('needed_push_count') / $observationDays, 2);
    }

    /**
     * Die Tageskarten der Bewertung, nach Tag sortiert. Ohne Bewertung eine leere Liste, dann ist alles 0.
     *
     * @return Collection<int, DailyCard>
     */
    private function dailyCards(): Collection
    {
        return $this->evaluation?->dailyCards ?? new Collection;
    }

    // --- Eichteil und Prüfblick ---

    /**
     * Treffer im Eichteil: Anzahl der gefundenen Fehler, 0 bis 3.
     *
     * Leer, solange keines der drei Felder ausgefüllt ist. Ein nicht durchgeführter Eichteil ist
     * keine Aussage, also nicht 0 Treffer. Ist erst ein Teil ausgefüllt, zählt das Ausgefüllte.
     * Leer auch, wenn die Zielgruppe keinen Eichteil hat (z. B. Azubi-Anwärter).
     *
     * In der Excel: =IF(COUNTA($S4:$U4)=0,"",COUNTIF($S4:$U4,"ja"))
     * - COUNTA(…)=0     → kein Feld ausgefüllt: null
     * - COUNTIF(…,"ja") → Anzahl der Felder mit true
     */
    public function calibrationHits(): ?int
    {
        if (! $this->internshipType->has_calibration) {
            return null;
        }

        $answers = collect([
            $this->evaluation?->found_error_obvious,
            $this->evaluation?->found_error_edge_case,
            $this->evaluation?->found_error_illogical,
            // noch offene Antworten zählen weder als gefunden noch als nicht gefunden
        ])->reject(fn (?bool $answer): bool => $answer === null);

        if ($answers->isEmpty()) {
            return null;
        }

        return $answers->filter()->count();
    }

    /**
     * Prüfblick aus dem Eichteil: Treffer + 1, also 0 Treffer = Note 1, 3 Treffer = Note 4.
     *
     * Das ist der berechnete Wert. Hat der Betreuer den Prüfblick überschrieben, zählt in Schnitt
     * und Zählern seine Note (siehe scores()).
     *
     * In der Excel: =IF($V4="","",$V4+1)
     */
    public function calibrationGrade(): ?int
    {
        $hits = $this->calibrationHits();

        if ($hits === null) {
            return null;
        }

        return $hits + 1;
    }

    /**
     * Hat der Betreuer den Prüfblick von Hand gesetzt? Dann gibt es für ihn eine gespeicherte Einzelnote.
     */
    public function calibrationGradeIsOverridden(): bool
    {
        return $this->calibrationOverride() !== null;
    }

    /**
     * Der von Hand gesetzte Prüfblick zur Anzeige: die Note oder "n.b.". Null, wenn er berechnet wird.
     */
    public function calibrationOverrideLabel(): ?string
    {
        $override = $this->calibrationOverride();

        if ($override === null) {
            return null;
        }

        return $override->not_observed ? 'n.b.' : (string) $override->grade;
    }

    /**
     * Die gespeicherte Einzelnote für den Prüfblick, also das Überschreiben. Null, wenn es keine gibt.
     */
    public function calibrationOverride(): ?Score
    {
        return $this->storedScores()->first(fn (Score $score): bool => $score->criterion->is_calculated);
    }

    /**
     * Der berechnete Prüfblick als Einzelnote, nur für die Rechnung, nicht gespeichert.
     * Sein Kriterium braucht nur den Bereich fachlich, damit die Filter ihn richtig einordnen.
     */
    private function calculatedCalibrationScore(int $grade): Score
    {
        $score = new Score(['grade' => $grade, 'not_observed' => false]);

        return $score->setRelation('criterion', new Criterion([
            'area' => CriterionArea::Technical,
            'name' => 'Prüfblick',
            'is_calculated' => true,
        ]));
    }

    // --- Schnitte und Zähler ---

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

        if ($grades->isEmpty()) {   // hat ein Bereich keine Note: dann leer statt 0, 0 wäre eine falsche Note
            return null;
        }

        return round($grades->avg(), 2);
    }

    /**
     * n.b. gesamt: Anzahl der nicht beobachteten Kriterien, ohne Bereich über alle, sonst nur in diesem Bereich.
     *
     * In der Excel: =COUNTIF($W4:$AL4,"n.b.") für alle, z. B. =COUNTIF($AI4:$AL4,"n.b.") für persönlich
     */
    public function notObservedCount(?CriterionArea $area = null): int
    {
        return $this->scores()
            ->filter(fn (Score $score): bool => $score->not_observed
                && ($area === null || $score->criterion->area === $area))
            ->count();
    }

    /**
     * Anzahl Noten 1 über alle Bereiche. Bei Festanstellung schließt schon eine einzige 1 die Schwelle aus.
     *
     * In der Excel: =COUNTIF($W4:$AL4,1)
     */
    public function gradeOneCount(): int
    {
        return $this->countGrade(1);
    }

    /**
     * Anzahl Noten 4, nur im Fachlichen. Bei Festanstellung ist mindestens eine verlangt.
     *
     * In der Excel: =COUNTIF($W4:$AC4,4)
     */
    public function technicalGradeFourCount(): int
    {
        return $this->countGrade(4, CriterionArea::Technical);
    }

    /**
     * Wie oft eine Note vorkommt: ohne Bereich über alle, sonst nur in diesem Bereich.
     */
    private function countGrade(int $grade, ?CriterionArea $area = null): int
    {
        return $this->scores()
            ->filter(fn (Score $score): bool => $score->grade === $grade
                && ($area === null || $score->criterion->area === $area))
            ->count();
    }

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
        return $this->scores()
            ->filter(fn (Score $score): bool => $score->criterion->area === $area && $score->grade !== null)
            ->pluck('grade');
    }

    // --- Belastbar?, Schwelle, Vorschlag, Abweichung ---

    /**
     * Belastbar?: Wurde in jedem Bereich genug beobachtet?
     *
     * Die Prüfungen in dieser Reihenfolge (Aufgabe S. 3, 10 S. 4 und S. 7):
     * 1. Zielgruppe ohne Noten (Schülerpraktikum, Orientierung) → entfällt
     * 2. Noch gar nichts eingetragen, weder Note noch n.b. → null (leer)
     * 3. Der schlechteste Bereich hat mehr n.b. als erlaubt → nicht belastbar, sonst ja
     * Erlaubt sind beim Praxissemester 1 n.b. je Bereich, sonst 2 (internship_types.max_not_observed_per_area).
     *
     * Abweichung von der Excel: Dort bleibt die Zelle leer, solange keine Zahl unter den Noten steht,
     * also auch bei lauter n.b. Bei uns sind lauter n.b. „nicht belastbar“, denn n.b. ist eine Aussage.
     *
     * In der Excel:
     *   =IF($B4="","",IF(OR($E4="Schülerpraktikum",$E4="Orientierung"),"entfällt",
     *    IF(COUNT($W4:$AL4)=0,"",
     *    IF(MAX(COUNTIF($W4:$AC4,"n.b."),COUNTIF($AD4:$AH4,"n.b."),COUNTIF($AI4:$AL4,"n.b."))
     *    >IF($E4="Praxissemester",1,2),"nicht belastbar","ja"))))
     * - $E4 = Schülerpraktikum …       → $this->internshipType->is_graded ist false
     * - COUNT(…)=0                    → $this->scores() ist leer
     * - COUNTIF(Bereich,"n.b.")       → notObservedCount(CriterionArea::…) je Bereich
     * - MAX(…)                        → der größte der drei Werte
     * - > IF(Praxissemester,1,2)      → > $this->internshipType->max_not_observed_per_area
     */
    public function reliability(): ?EvaluationReliability
    {
        // prüft ob Belastbar? entfällt
        if (! $this->internshipType->is_graded) {
            return EvaluationReliability::NotApplicable;
        }

        // hier ist is_graded wahr
        // prüfen ob Noten schon eingetragen wurden
        if ($this->scores()->isEmpty()) {
            return null;
        }

        // Bereich mit meisten n.b
        // weil unterschiedliche Anzahl von n.b in Bereichen erlaubt sind
        // abhängig von InternshipType
        $mostNotObserved = max(array_map(
            fn (CriterionArea $area): int => $this->notObservedCount($area),
            CriterionArea::cases(),
        ));

        // mehr als erlaubt dann nicht belastbar
        if ($mostNotObserved > $this->internshipType->max_not_observed_per_area) {
            return EvaluationReliability::NotReliable;
        }

        return EvaluationReliability::Reliable;
    }

    /**
     * Schwelle: Reichen die Noten für „weiterverfolgen“? Welche Regel gilt, steht an der Zielgruppe.
     *
     * Die Prüfungen in dieser Reihenfolge (Aufgabe S. 3, 10 S. 5):
     * 1. Die Zielgruppe hat keine Schwellenregel (wird nicht benotet) → entfällt
     * 2. Noch kein Schnitt fachlich → null (leer)
     * 3. Je nach Regel der Zielgruppe: meetsApprenticeRule() oder meetsEmploymentRule() → erfüllt oder nicht erfüllt
     *
     * In der Excel:
     *   =IF($E4="","",IF($E4="Schülerpraktikum","entfällt",IF($AM4="","",
     *    IF($E4="Azubi-Anwärter",
     *       IF(AND($AM4>=3,COUNTIF($AD4:$AH4,1)=0),"erfüllt","nicht erfüllt"),
     *       IF(AND($AM4>=3.5,$AR4>=1,$AQ4=0,$AO4>=3),"erfüllt","nicht erfüllt")))))
     * - $E4 = Schülerpraktikum         → $this->internshipType->threshold_rule ist null
     * - $AM4 = ""                     → average(CriterionArea::Technical) ist null
     * - $E4 = Azubi-Anwärter … sonst  → threshold_rule ist Apprentice oder Employment
     */
    public function threshold(): ?EvaluationThreshold
    {
        // Zielgruppe ohne Schwellenregel (wird nicht benotet)
        // also Schwelle entfällt
        if ($this->internshipType->threshold_rule === null) {
            return EvaluationThreshold::NotApplicable;
        }

        // ohne Schnitt fachlich bleibt die Schwelle leer
        // nicht "nicht erfüllt"
        if ($this->average(CriterionArea::Technical) === null) {
            return null;
        }

        // die Regel der Zielgruppe entscheidet über Schwellenvoraussetzung
        // Praxissemester hat Festanstellungsregeln
        $met = match ($this->internshipType->threshold_rule) {
            InternshipTypeThresholdRule::Apprentice => $this->meetsApprenticeRule(),
            InternshipTypeThresholdRule::Employment => $this->meetsEmploymentRule(),
        };

        return $met ? EvaluationThreshold::Met : EvaluationThreshold::NotMet;
    }

    /**
     * Vorschlag: was die Rechnung empfiehlt. Er ist keine Entscheidung, die Empfehlung setzt der Betreuer.
     *
     * Schwelle erfüllt → weiterverfolgen. Nicht erfüllt: ab Schnitt fachlich 2,5 offen, darunter nicht
     * weiterverfolgen. Ist die Schwelle leer oder entfällt sie, gibt es keinen Vorschlag (null).
     *
     * In der Excel: =IF(OR($AS4="",$AS4="entfällt"),"",IF($AS4="erfüllt","weiterverfolgen",
     *               IF($AL4>=2.5,"offen","nicht weiterverfolgen")))
     * - $AS4  → threshold()
     * - $AL4  → average(CriterionArea::Technical)
     */
    public function proposal(): ?EvaluationRecommendation
    {
        $threshold = $this->threshold();

        if ($threshold === EvaluationThreshold::Met) {
            return EvaluationRecommendation::Pursue;
        }

        // der Schnitt fachlich ist hier nie null, sonst wäre schon die Schwelle leer
        if ($threshold === EvaluationThreshold::NotMet) {
            if ($this->average(CriterionArea::Technical) >= self::PROPOSAL_OPEN_MIN_TECHNICAL_AVERAGE) {
                return EvaluationRecommendation::Open;
            }

            return EvaluationRecommendation::DoNotPursue;
        }

        return null;
    }

    /**
     * Abweichung: Die Empfehlung des Betreuers unterscheidet sich vom Vorschlag.
     *
     * Das ist erlaubt, gehört aber in die Begründung. Nur wenn es beides gibt, kann es eine Abweichung sein:
     * Ohne Vorschlag oder ohne Empfehlung ist es keine.
     *
     * In der Excel: =IF(OR($AU4="",$AV4=""),"",IF($AU4=$AV4,"","abweichend"))
     * - $AU4  → proposal()
     * - $AV4  → $this->evaluation?->recommendation (vom Betreuer gesetzt, gespeichert)
     * - ""    → bei uns false
     */
    public function isDeviating(): bool
    {
        $proposal = $this->proposal();
        $recommendation = $this->evaluation?->recommendation;

        if ($proposal === null || $recommendation === null) {
            return false;
        }

        return $recommendation !== $proposal;
    }

    /**
     * Azubi-Regel: Schnitt fachlich ≥ 3 und keine einzige 1 im Sachlichen.
     *
     * Eine 1 im Fachlichen oder Persönlichen spielt hier keine Rolle.
     *
     * In der Excel: AND($AM4>=3, COUNTIF($AD4:$AH4,1)=0)
     * - $AM4                  → average(CriterionArea::Technical)
     * - COUNTIF($AD4:$AH4,1)  → countGrade(1, CriterionArea::WorkHabits)
     */
    private function meetsApprenticeRule(): bool
    {
        // fachlicher Schnitt liegt über Schwelle?
        if (! ($this->average(CriterionArea::Technical) >= self::APPRENTICE_MIN_TECHNICAL_AVERAGE)) {
            return false;
        }

        // gibt es eine 1 im Sachlichen?
        // (eine 1 im Fachlichen oder Persönlichen ist hier egal)
        if (($this->countGrade(1, CriterionArea::WorkHabits) !== 0)) {
            return false;
        }

        return true;
    }

    /**
     * Festanstellungs-Regel: Schnitt fachlich ≥ 3,5 und mindestens eine 4 im Fachlichen
     * und nirgends eine 1 und Schnitt persönlich ≥ 3.
     *
     * Ohne Schnitt persönlich (noch keine persönliche Note oder alle n.b.) ist die Regel nicht erfüllt (O29).
     * Das muss ausdrücklich geprüft werden: In PHP ist null >= 3 zwar falsch, aber nur aus Zufall.
     *
     * In der Excel: AND($AM4>=3.5, $AR4>=1, $AQ4=0, $AO4>=3)
     * - $AM4  → average(CriterionArea::Technical)
     * - $AR4  → technicalGradeFourCount()
     * - $AQ4  → gradeOneCount()
     * - $AO4  → average(CriterionArea::Personal); in der Excel ist "" >= 3 sogar WAHR (O29)
     */
    private function meetsEmploymentRule(): bool
    {
        // fachlicher Schnitt liegt über Schwelle?
        if (! ($this->average(CriterionArea::Technical) >= self::EMPLOYMENT_MIN_TECHNICAL_AVERAGE)) {
            return false;
        }

        $personalAverage = $this->average(CriterionArea::Personal);

        // persönlicher Schnitt auf null prüfen
        // anders als fachlich wo es schon in threshold() geprüft wird
        if ($personalAverage === null) {
            return false;
        }

        // persönlicher Schnitt liegt über Schwelle?
        if (! ($personalAverage >= self::EMPLOYMENT_MIN_PERSONAL_AVERAGE)) {
            return false;
        }

        // gibt es mindestens eine 4 im Fachlichen?
        if ($this->countGrade(4, CriterionArea::Technical) === 0) {
            return false;
        }

        // gibt es in einem Bereich eine 1?
        foreach (CriterionArea::cases() as $case) {
            if ($this->countGrade(1, $case) !== 0) {
                return false;
            }
        }

        return true;
    }

    // --- Abschließen (O26) ---

    /**
     * Warnungen vor dem Abschließen: Was ist noch unfertig oder fraglich? Leer, wenn nichts dagegen spricht.
     *
     * Warnungen halten das Abschließen nicht auf. Der Betreuer sieht sie und kann trotzdem abschließen (O26).
     * In dieser Reihenfolge:
     * 1. Noch offene Kriterien: „Noch 3 von 15 Kriterien offen.“
     * 2. Ist die Bewertung nicht belastbar, je Bereich mit zu vielen n.b. eine Warnung:
     *    „Nicht belastbar: 3 n.b. im Bereich Persönlich, erlaubt sind 2.“
     *
     * Wie viele Kriterien offen sind, weiß der Controller, denn er kennt die Liste der Kriterien. Hier wird nur entschieden.
     *
     * @return list<string>
     */
    public function submissionWarnings(int $openCriteriaCount, int $gradableCriteriaCount): array
    {
        $warnings = [];

        // wurden nicht alle Noten gesetzt
        if ($openCriteriaCount > 0) {
            $warnings[] = "Noch {$openCriteriaCount} von {$gradableCriteriaCount} Kriterien offen.";
        }

        // Prüfung ob Belastbar?
        // wenn nicht belastbar heißt ein Bereich hat zu viele n.b Einträge
        if ($this->reliability() === EvaluationReliability::NotReliable) {
            // pro Zielgruppe ist festgelegt, wie viele n.b Einträge
            // pro Bereich (Sachlich, Fachlich, Persönlich) erlaubt sind
            $maxNotObserved = $this->internshipType->max_not_observed_per_area;

            // Bereiche mit zu vielen n.b Einträgen finden
            foreach (CriterionArea::cases() as $area) {
                $notObservedCount = $this->notObservedCount($area);

                if ($notObservedCount > $maxNotObserved) {
                    $warnings[] = "Nicht belastbar: {$notObservedCount} n.b. im Bereich {$area->label()}, erlaubt sind {$maxNotObserved}.";
                }
            }
        }

        return $warnings;
    }

    /**
     * Ist das Ergebnis endgültig? Erst dann zeigen Matrix und Übersicht Belastbar?, Schwelle, Vorschlag und „abweichend“.
     *
     * Endgültig ist es, sobald der Betreuer abgeschlossen hat: zur Prüfung oder freigegeben (O26).
     * Vorher wäre „ja“ oder „erfüllt“ oft verfrüht, weil noch Kriterien offen sein können.
     * Die Seite Entscheidung zeigt die Werte trotzdem vorher, als Vorschau für den Betreuer.
     */
    public function isFinal(): bool
    {
        // Gerüst: Bis die Regel steht, ist nichts endgültig, Matrix und Übersicht zeigen also einen Strich.
        // Kein throw, weil Matrix und Übersicht die Methode bei jedem Aufruf fragen.
        // Hinweise:
        // - Die Bedingung gibt es schon als Evaluation::isLocked().
        // - Ohne Bewertung ($this->evaluation ist null) ist nichts endgültig.
        return false;
    }

    // --- Gemeinsame Grundlage: alle Noten, mit denen gerechnet wird ---

    /**
     * Alle Noten, mit denen gerechnet wird: die gespeicherten Einzelnoten und dazu der berechnete
     * Prüfblick, solange er nicht von Hand überschrieben ist. So zählen Schnitt fachlich und die
     * Zähler den Prüfblick mit, wie in der Excel, ohne dass sie ihn kennen müssen.
     *
     * @return Collection<int, Score>
     */
    private function scores(): Collection
    {
        $calibrationGrade = $this->calibrationGrade();

        if ($calibrationGrade === null || $this->calibrationGradeIsOverridden()) {
            return $this->storedScores();
        }

        return $this->storedScores()->concat([$this->calculatedCalibrationScore($calibrationGrade)]);
    }

    /**
     * Die gespeicherten Einzelnoten der Bewertung. Ohne Bewertung eine leere Liste, dann sind alle Zähler 0.
     *
     * @return Collection<int, Score>
     */
    private function storedScores(): Collection
    {
        return $this->evaluation?->scores ?? new Collection;
    }
}
