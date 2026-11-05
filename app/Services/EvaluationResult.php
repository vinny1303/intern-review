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
use App\Models\WeeklyCard;
use Illuminate\Support\Collection;

/**
 * Die Auswertung eines Bogens (Konzept, Kapitel 5, Auswertung).
 *
 * Alle Rechenregeln und Schwellenwerte stehen hier und nur hier. Gerechnet wird bei jedem
 * Aufruf aus den gespeicherten Noten, gespeichert wird nichts. So gibt es keine zweite Wahrheit:
 * Ändert sich eine Note, stimmt der Schnitt sofort.
 *
 * Erwartet die Noten samt Kriterium, also vorher evaluation.scores.criterion laden.
 * Dazu evaluation.dailyCards und evaluation.weeklyCards: für die Auszählung der Belegkarte und, ob deren Noten zählen (O20).
 * Die Zielgruppe entscheidet mit, welche Regeln gelten (z. B. ob es einen Eichteil gibt).
 *
 * Aufbau in der Reihenfolge, in der die Werte aufeinander aufbauen: Belegkarte, Eichteil und Prüfblick,
 * Schnitte und Zähler, Belastbar?/Schwelle/Vorschlag/Abweichung, Abschließen, zuletzt die gemeinsame
 * Grundlage (scores()). Je Abschnitt stehen erst die öffentlichen Methoden, darunter ihre Hilfsmethoden.
 *
 * Zu jedem Wert steht die Formel der Excel (Blatt Bewertungen, Zeile 4) dabei, damit man vergleichen kann.
 * Wo wir bewusst anders rechnen, steht es ausdrücklich da.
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
     * Belegkarte: Unter so vielen Beobachtungstagen ist die Auszählung nicht belastbar (Aufgabe S. 2, 09 S. 2, O20).
     */
    public const MIN_OBSERVATION_DAYS = 4;

    /**
     * Belegkarte: So viele Beobachtungstage zählt eine Wochenkarte (O16).
     */
    public const DAYS_PER_WEEKLY_CARD = 5;

    /**
     * @param  Evaluation|null  $evaluation  null, solange für den Praktikanten noch nichts erfasst ist
     * @param  InternshipType  $internshipType  die Zielgruppe des Praktikanten
     */
    public function __construct(private ?Evaluation $evaluation, private InternshipType $internshipType) {}

    // --- Belegkarte: Beobachtungstage, Summen, TE-Anteil, AN je Tag ---

    /**
     * Beobachtungstage: Anzahl der Tageskarten und dazu DAYS_PER_WEEKLY_CARD je Wochenkarte (O16).
     *
     * Ohne Bewertung oder ohne Karten 0. Geteilt wird erst in den Anteilen, die fangen die 0 selbst ab.
     *
     * In der Excel von Hand eingetragen (Spalte J), keine Formel.
     */
    public function observationDays(): int
    {
        return $this->weeklyCards()->count() * self::DAYS_PER_WEEKLY_CARD +
            $this->dailyCards()->count();
    }

    /**
     * Auszählung belastbar?: Gibt es genug Beobachtungstage, um aus der Belegkarte Noten abzuleiten?
     *
     * Unter MIN_OBSERVATION_DAYS nicht (Aufgabe S. 2; 09 S. 2: „in der Maske dann n.b. eintragen“).
     * Dann zählen die Noten der Kriterien aus der Belegkarte als n.b., siehe scores() (O20, O21).
     *
     * Hat die Zielgruppe min_weekly_cards (Praxissemester: 4), zählen stattdessen die Wochenkarten:
     * „weniger als vier ausgefüllte Wochenkarten heißt n.b.“ (09, S. 2; O20).
     *
     * In der Excel keine Formel, dort trägt der Betreuer die n.b. von Hand ein.
     */
    public function isObservationCountReliable(): bool
    {
        if ($this->internshipType->min_weekly_cards) {
            return $this->dailyCards()->count() >= $this->internshipType->min_weekly_cards;
        }
        
        return $this->observationDays() >= self::MIN_OBSERVATION_DAYS;
    }

    /**
     * Summe eines Kürzels über alle Tages- und Wochenkarten, z. B. observationSum('needed_push_count') für AN.
     * Auf der Tageskarte wird jedes Kürzel je Tag nur angekreuzt (O15), auf der Wochenkarte steht,
     * an wie vielen Tagen der Woche es vorkam. Die Summe ist also immer die Zahl der Tage mit diesem Kürzel.
     * Beide Karten haben dieselben Spalten.
     *
     * Erlaubt sind die Spalten aus DailyCard::COUNT_FIELDS. Ohne Karten 0.
     *
     * In der Excel von Hand eingetragen (Spalten K bis P, also NF bis EI), keine Formel.
     */
    public function observationSum(string $countField): int
    {
        return $this->dailyCards()->sum($countField) + $this->weeklyCards()->sum($countField);
    }

    /**
     * TE-Anteil: Tage mit TE ÷ Beobachtungstage, als Anteil von 0 bis 1 (0,6 heißt 60 %).
     *
     * TE wird wie jedes Kürzel je Tag nur angekreuzt (O15), die Summe TE ist also die Zahl der Tage mit TE. Damit stimmen die
     * Formel der Excel und die Regel der Maske („TE über der Hälfte der Tage → 4“) überein, und der Anteil
     * bleibt bei höchstens 100 %. Ohne Beobachtungstage null, die Excel zeigt dort #DIV/0!.
     * Nicht gerundet, wie in der Excel. Gerundet wird erst in der Anzeige.
     *
     * In der Excel: =IF(OR($J4="",$L4=""),"",$L4/$J4)
     */
    public function selfTestedShare(): ?float
    {
        $observationDays = $this->observationDays();

        // ohne Beobachtungstage gibt es keinen Anteil
        // es würde eine Division durch 0 entstehen
        if ($observationDays === 0) {
            return null;
        }

        // damit es nie Anteile über 100 Prozent gibt
        $daysWithSelfTest = $this->dailyCards()
            ->filter(fn (DailyCard $card): bool => $card->self_tested_count > 0)
            ->count();
        $weeksWithSelfTest = $this->weeklyCards()
            ->filter(fn (WeeklyCard $card): bool => $card->self_tested_count > 0)
            ->count() * self::DAYS_PER_WEEKLY_CARD;

        return ($daysWithSelfTest + $weeksWithSelfTest) / $observationDays;
    }

    /**
     * AN je Tag: Summe AN ÷ Beobachtungstage, auf 2 Stellen gerundet.
     *
     * AN wird je Tag nur angekreuzt (O15), es sind also die Tage mit AN, höchstens 1,00 (jeden Tag).
     * Ohne Beobachtungstage null, die Excel zeigt dort #DIV/0!.
     *
     * In der Excel: =IF(OR($J4="",$M4=""),"",ROUND($M4/$J4,2))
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

    /**
     * Die Wochenkarten der Bewertung (ab W3), nach Woche sortiert. Ohne Bewertung eine leere Liste.
     *
     * @return Collection<int, WeeklyCard>
     */
    private function weeklyCards(): Collection
    {
        return $this->evaluation?->weeklyCards ?? new Collection;
    }

    // --- Eichteil und Prüfblick ---

    /**
     * Treffer im Eichteil: Anzahl der gefundenen Fehler, 0 bis 3.
     *
     * Leer, solange keines der drei Felder ausgefüllt ist. Ein nicht durchgeführter Eichteil ist
     * keine Aussage, also nicht 0 Treffer. Ist erst ein Teil ausgefüllt, zählt das Ausgefüllte.
     * Leer auch, wenn die Zielgruppe keinen Eichteil hat (Schülerpraktikum, Orientierung, O28).
     *
     * In der Excel: =IF(COUNTA($S4:$U4)=0,"",COUNTIF($S4:$U4,"ja"))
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
     * In der Excel: =IF($B4="","",COUNTIF($W4:$AL4,"n.b.")), je Bereich wie in der Formel von Belastbar?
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
     * In der Excel: =IF($B4="","",COUNTIF($W4:$AL4,1))
     */
    public function gradeOneCount(): int
    {
        return $this->countGrade(1);
    }

    /**
     * Anzahl Noten 4, nur im Fachlichen. Bei Festanstellung ist mindestens eine verlangt.
     *
     * Der Prüfblick zählt mit, wie in der Excel: Er ist eine der Spalten W bis AC (O33).
     *
     * In der Excel: =IF($B4="","",COUNTIF($W4:$AC4,4))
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
     * Belastbar?: Wurde in jedem Bereich genug beobachtet? (Aufgabe S. 3, 10 S. 4 und S. 7)
     *
     * Entfällt bei Zielgruppen ohne Noten. Leer, solange weder eine Note noch ein n.b. eingetragen ist.
     * Sonst zählt der Bereich mit den meisten n.b.: Liegt er über der Grenze der Zielgruppe
     * (max_not_observed_per_area, beim Praxissemester 1, sonst 2), ist die Bewertung nicht belastbar.
     *
     * Anders als die Excel:
     * - Die Excel erkennt die Zielgruppen am Namen, wir an is_graded und max_not_observed_per_area.
     * - Lauter n.b. sind bei uns „nicht belastbar“, denn n.b. ist eine Aussage. Die Excel bleibt dort
     *   leer, solange keine Zahl unter den Noten steht.
     *
     * In der Excel:
     *   =IF($B4="","",IF(OR($E4="Schülerpraktikum",$E4="Orientierung"),"entfällt",
     *    IF(COUNT($W4:$AL4)=0,"",
     *    IF(MAX(COUNTIF($W4:$AC4,"n.b."),COUNTIF($AD4:$AH4,"n.b."),COUNTIF($AI4:$AL4,"n.b."))
     *    >IF($E4="Praxissemester",1,2),"nicht belastbar","ja"))))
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
     * Schwelle: Reichen die Noten für „weiterverfolgen“? (Aufgabe S. 3, 10 S. 5)
     *
     * Welche Regel gilt, steht an der Zielgruppe (threshold_rule): Azubi-Regel oder Festanstellungs-Regel.
     * Ohne Regel entfällt die Schwelle. Ohne Schnitt fachlich bleibt sie leer, nicht „nicht erfüllt“.
     *
     * Anders als die Excel: Sie erkennt die Regel am Namen der Zielgruppe, und jede Zielgruppe außer dem
     * Azubi-Anwärter fällt in die Festanstellungs-Regel, auch eine neue. Bei uns braucht jede ihre Angabe.
     *
     * In der Excel:
     *   =IF($E4="","",IF(OR($E4="Schülerpraktikum",$E4="Orientierung"),"entfällt",IF($AM4="","",
     *    IF($E4="Azubi-Anwärter",
     *       IF(AND($AM4>=3,COUNTIF($AD4:$AH4,1)=0),"erfüllt","nicht erfüllt"),
     *       IF(AND($AM4>=3.5,$AR4>=1,$AQ4=0,$AO4>=3),"erfüllt","nicht erfüllt")))))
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
     * In der Excel: =IF(OR($AT4="",$AT4="entfällt"),"",IF($AT4="erfüllt","weiterverfolgen",
     *               IF($AM4>=2.5,"offen","nicht weiterverfolgen")))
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
     * Wo die Excel die Zelle leer lässt, ist es bei uns false.
     *
     * In der Excel: =IF(OR($AU4="",$AV4=""),"",IF($AU4=$AV4,"","abweichend"))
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
     * In der Excel, Teil der Schwelle: AND($AM4>=3,COUNTIF($AD4:$AH4,1)=0)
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
     * In der Excel ist "" >= 3 sogar WAHR, dort wäre die Regel also erfüllt.
     *
     * In der Excel, Teil der Schwelle: AND($AM4>=3.5,$AR4>=1,$AQ4=0,$AO4>=3)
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
     * Erst die offenen Kriterien („Noch 3 von 15 Kriterien offen.“), dann je Bereich mit zu vielen n.b.
     * eine Zeile („Nicht belastbar: 3 n.b. im Bereich Persönlich, erlaubt sind 2.“). Kein Gegenstück in der Excel.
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
        return $this->evaluation?->isLocked() ?? false;
    }

    // --- Gemeinsame Grundlage: alle Noten, mit denen gerechnet wird ---

    /** Alle Noten, mit denen gerechnet wird: die gespeicherten Einzelnoten und dazu der berechnete
     * Prüfblick, solange er nicht von Hand überschrieben ist. So zählen Schnitt fachlich und die
     * Zähler den Prüfblick mit, wie in der Excel, ohne dass sie ihn kennen müssen.
     *
     * Ist die Auszählung der Belegkarte nicht belastbar (isObservationCountReliable), zählt jede Note eines
     * Kriteriums aus der Belegkarte als n.b. (O20). Gespeichert bleibt die Note des Betreuers,
     * ab dem 4. Beobachtungstag zählt sie wieder. Offene Kriterien bleiben offen.
     *
     * Bei Zielgruppen ohne Noten keine, auch wenn noch welche gespeichert sind
     * (Härtefall: Zielgruppe nachträglich geändert). Dann bleiben alle Schnitte leer und alle Zähler 0.
     *
     * @return Collection<int, Score>
     */
    private function scores(): Collection
    {
        if (! $this->internshipType->is_graded) {
            return new Collection;
        }

        $scores = $this->storedScores();
        $calibrationGrade = $this->calibrationGrade();

        if ($calibrationGrade !== null && ! $this->calibrationGradeIsOverridden()) {
            $scores = $scores->concat([$this->calculatedCalibrationScore($calibrationGrade)]);
        }

        if (! $this->isObservationCountReliable()) {
            $scores = $scores->map(fn (Score $score): Score => $score->criterion->based_on_observations
                ? $this->notObservedScore($score->criterion)
                : $score);
        }

        return $scores;
    }

    /**
     * Eine Einzelnote „n.b.“ für ein Kriterium, nur für die Rechnung, nicht gespeichert.
     * Für die Kriterien aus der Belegkarte, solange die Auszählung nicht belastbar ist (O20).
     */
    private function notObservedScore(Criterion $criterion): Score
    {
        $score = new Score(['grade' => null, 'not_observed' => true]);

        return $score->setRelation('criterion', $criterion);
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
