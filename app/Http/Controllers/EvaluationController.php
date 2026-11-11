<?php

namespace App\Http\Controllers;

use App\Enums\CriterionArea;
use App\Enums\EvaluationAskedWhenStuck;
use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationSelfTyping;
use App\Enums\EvaluationStatus;
use App\Http\Requests\SubmitEvaluationRequest;
use App\Http\Requests\UpdateCalibrationRequest;
use App\Http\Requests\UpdateDecisionRequest;
use App\Http\Requests\UpdateProgressRequest;
use App\Http\Requests\UpdateScoresRequest;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\Milestone;
use App\Models\Score;
use App\Models\WeeklyCard;
use App\Services\EvaluationResult;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Die Bewertung eines Praktikanten: eine Übersicht und je Abschnitt eine Seite zum Ausfüllen.
 *
 * Jeder Abschnitt hat eine edit-Methode (Formular anzeigen) und eine update-Methode (speichern).
 * Ausnahme ist die Belegkarte: Sie listet Tages- und Wochenkarten, die DailyCardController und WeeklyCardController einzeln speichern.
 * Die Bewertung wird beim ersten Speichern automatisch angelegt (evaluationFor).
 *
 * Dazu der Ablauf (O26): submit() (Betreuer schließt ab) und approve() (Leiter gibt frei).
 *
 * Wer bearbeiten darf, regelt InternPolicy::evaluate. Die Anzeige-Methoden fragen sie über Gate::authorize
 * (spätestens in sectionView), die Speicher-Methoden über authorize() in ihrem Request.
 */
class EvaluationController extends Controller
{
    /**
     * Übersicht: Kopfdaten, Auswertung und Stand der einzelnen Abschnitte.
     *
     * Bei Zielgruppen ohne Noten, für die Etappen angelegt sind, steht an der Stelle der Einzelnoten der Abschnitt Etappen (O41).
     * Liegt die Bewertung zur Prüfung, sieht der Leiter dort auch die Endabnahme mit „Freigeben“ (InternPolicy::approve).
     */
    public function show(Intern $intern): View
    {
        Gate::authorize('view', $intern);

        $intern->load(['mentor', 'internshipType.milestones', 'evaluation.scores.criterion', 'evaluation.dailyCards', 'evaluation.weeklyCards', 'evaluation.milestones']);

        $evaluation = $intern->evaluation;
        $result = $intern->evaluationResult();
        $showsMilestones = ! $intern->internshipType->is_graded && $intern->internshipType->milestones->isNotEmpty();

        return view('evaluations.show', [
            'intern' => $intern,
            'result' => $result,
            'workflowStatus' => $this->workflowStatus($evaluation),
            'sections' => [
                [
                    'title' => 'Eichteil und Prüfblick',
                    'status' => $this->calibrationStatus($intern, $result),
                    'route' => $intern->internshipType->has_calibration ? 'interns.evaluation.calibration' : null,
                ],
                ['title' => 'Belegkarte', 'status' => $this->observationsStatus($intern), 'route' => 'interns.evaluation.observations'],
                $showsMilestones
                    ? ['title' => 'Etappen', 'status' => $this->progressStatus($intern), 'route' => 'interns.evaluation.progress']
                    : [
                        'title' => 'Einzelnoten',
                        'status' => $intern->internshipType->is_graded ? $this->scoresStatus($evaluation) : 'entfällt für diese Zielgruppe',
                        'route' => $intern->internshipType->is_graded ? 'interns.evaluation.scores' : null,
                    ],
                ['title' => 'Entscheidung', 'status' => $this->decisionStatus($intern), 'route' => 'interns.evaluation.decision'],
            ],
        ]);
    }

    /**
     * Abschnitt Eichteil und Prüfblick: Wurden die drei eingebauten Fehler gefunden?
     * Dazu der Prüfblick, berechnet oder von Hand gesetzt.
     */
    public function editCalibration(Intern $intern): View
    {
        Gate::authorize('evaluate', $intern);
        $this->ensureCalibrationApplies($intern);

        $result = $intern->evaluationResult();
        $override = $result->calibrationOverride();

        return $this->sectionView('evaluations.calibration', $intern, [
            'calculatedCalibrationGrade' => $result->calibrationGrade(),
            'calibrationOverride' => match (true) {
                $override === null => '',
                $override->not_observed => UpdateScoresRequest::NOT_OBSERVED,
                default => (string) $override->grade,
            },
        ]);
    }

    /**
     * Speichert den Abschnitt Eichteil und, wenn angegeben, den von Hand gesetzten Prüfblick.
     *
     * Fehlt das Feld Prüfblick ganz, bleibt er, wie er ist.
     */
    public function updateCalibration(UpdateCalibrationRequest $request, Intern $intern): RedirectResponse
    {
        $this->ensureCalibrationApplies($intern);

        DB::transaction(function () use ($request, $intern): void {
            $evaluation = $this->evaluationFor($intern);
            $evaluation->update($request->safe()->except('calibration_grade'));

            $calibrationCriterion = Criterion::calculated()->first();

            if ($calibrationCriterion !== null && $request->exists('calibration_grade')) {
                $this->saveScore($evaluation, $calibrationCriterion->id, $request->validated('calibration_grade'));
            }
        });

        return $this->backToOverview($intern, 'Eichteil gespeichert.');
    }

    /**
     * Abschnitt Belegkarte: die Tageskarten T1, T2, … und ab W3 die Wochenkarten, mit Links zum Anlegen, Ändern
     * und Löschen, darunter die Auszählung (Summen, Beobachtungstage, TE-Anteil, AN je Tag).
     */
    public function showObservations(Intern $intern): View
    {
        $intern->load(['evaluation.dailyCards', 'evaluation.weeklyCards']);
        $weeklyCards = $intern->evaluation?->weeklyCards ?? collect();
        $weeklyCardWeeks = $intern->weeklyCardWeeks();
        $countFields = $intern->internshipType->observationFields();

        return $this->sectionView('evaluations.observations', $intern, [
            'dailyCards' => $intern->evaluation?->dailyCards ?? collect(),
            'maxDailyCards' => $intern->maxDailyCards(),
            'weeklyCards' => $weeklyCards,
            'weeklyCardWeeks' => $weeklyCardWeeks,
            // die erste Woche ab W3 ohne Karte, null wenn alle da sind
            'nextFreeWeek' => collect($weeklyCardWeeks)->diff($weeklyCards->pluck('week'))->first(),
            'countFields' => $countFields,
            'reviewFields' => WeeklyCard::REVIEW_FIELDS,
            'result' => $intern->evaluationResult(),
        ]);
    }

    /**
     * Abschnitt Etappen (Kurzbogen, 08, S. 6 f.): An welchem Tag hat der Praktikant welche Etappe erreicht?
     *
     * Nur bei Zielgruppen mit Etappen, vorläufig Schülerpraktikum und Orientierung (O41).
     */
    public function editProgress(Intern $intern): View
    {
        Gate::authorize('evaluate', $intern);
        $this->ensureProgressApplies($intern);

        return $this->sectionView('evaluations.progress', $intern, [
            'milestones' => $intern->internshipType->milestones,
            'reachedOn' => $intern->evaluation?->milestones
                ->mapWithKeys(fn (Milestone $milestone): array => [$milestone->id => $milestone->pivot->reached_on->format('Y-m-d')])
                ->all() ?? [],
        ]);
    }

    /**
     * Speichert den Abschnitt Etappen. Ein leeres Feld heißt: nicht erreicht.
     *
     * Gespeichert werden nur Etappen mit Datum. sync() entfernt, was nicht mehr in der Liste steht,
     * so wird aus einem geleerten Feld wieder „nicht erreicht“.
     */
    public function updateProgress(UpdateProgressRequest $request, Intern $intern): RedirectResponse
    {
        $this->ensureProgressApplies($intern);

        $reached = collect($request->validated('milestones', []))
            ->filter()
            ->map(fn (string $date): array => ['reached_on' => $date])
            ->all();

        $this->evaluationFor($intern)->milestones()->sync($reached);

        return $this->backToOverview($intern, 'Etappen gespeichert.');
    }

    /**
     * Abschnitt Einzelnoten: je Kriterium 1 bis 4 oder n.b., gruppiert nach Bereich.
     */
    public function editScores(Intern $intern): View
    {
        Gate::authorize('evaluate', $intern);
        $this->ensureGradingApplies($intern);

        $intern->load(['evaluation.dailyCards', 'evaluation.weeklyCards']);

        return $this->sectionView('evaluations.scores', $intern, [
            'result' => $intern->evaluationResult(),
            'criteriaByArea' => $this->gradableCriteria()->groupBy(fn (Criterion $criterion) => $criterion->area->value),
            'areas' => CriterionArea::cases(),
            'scoresByCriterion' => $intern->evaluation?->scores->keyBy('criterion_id') ?? collect(),
        ]);
    }

    /**
     * Speichert den Abschnitt Einzelnoten: je Kriterium Note oder n.b., „offen“ löscht eine vorhandene Einzelnote.
     */
    public function updateScores(UpdateScoresRequest $request, Intern $intern): RedirectResponse
    {
        $this->ensureGradingApplies($intern);

        $evaluation = $this->evaluationFor($intern);

        DB::transaction(function () use ($request, $evaluation): void {
            foreach ($request->validated('scores', []) as $criterionId => $value) {
                $this->saveScore($evaluation, $criterionId, $value);
            }
        });

        return $this->backToOverview($intern, 'Einzelnoten gespeichert.');
    }

    /**
     * Abschnitt Entscheidung: oben, was das System ausrechnet (Auswertung, Belastbar?, Schwelle, Vorschlag),
     * darunter Empfehlung, Begründung und der Button zum Abschließen.
     * Bei Zielgruppen ohne Noten steht hier der Kurzbogen (08, S. 6 f.; O42): AN, KO und NF aus der Belegkarte,
     * die Fragen zur Beobachtung und die Beobachtung in drei Sätzen.
     *
     * Sind noch Kriterien offen, ist der Vorschlag vorläufig. Die Seite zeigt dann, wie viele fehlen.
     */
    public function editDecision(Intern $intern): View
    {
        $intern->load(['internshipType', 'evaluation.scores.criterion', 'evaluation.dailyCards', 'evaluation.weeklyCards']);

        return $this->sectionView('evaluations.decision', $intern, [
            'recommendations' => EvaluationRecommendation::decisions(),
            'selfTypingOptions' => EvaluationSelfTyping::cases(),
            'askedWhenStuckOptions' => EvaluationAskedWhenStuck::cases(),
            'result' => $intern->evaluationResult(),
            'gradableCriteriaCount' => $this->gradableCriteria()->count(),
            'openCriteriaCount' => $this->openCriteriaCount($intern),
        ]);
    }

    /**
     * Speichert den Abschnitt Entscheidung. Das ist noch kein Abschließen, dafür gibt es submit().
     */
    public function updateDecision(UpdateDecisionRequest $request, Intern $intern): RedirectResponse
    {
        $this->evaluationFor($intern)->update($request->validated());

        return $this->backToOverview($intern, 'Entscheidung gespeichert.');
    }

    /**
     * Schließt die Bewertung ab: Der Betreuer gibt sie zur Prüfung an den Leiter (O26). Danach ist sie für ihn gesperrt.
     *
     * Gibt es Warnungen (EvaluationResult::submissionWarnings), geht es erst zurück zur Seite Entscheidung.
     * Abgeschlossen wird dann über „Trotzdem abschließen“, das confirmed mitschickt.
     * Was zum Abschließen Pflicht ist, prüft vorher SubmitEvaluationRequest.
     */
    public function submit(SubmitEvaluationRequest $request, Intern $intern): RedirectResponse
    {
        $intern->load(['internshipType', 'evaluation.scores.criterion', 'evaluation.dailyCards', 'evaluation.weeklyCards']);

        $submissionWarnings = $intern->evaluationResult()->submissionWarnings(
            $this->openCriteriaCount($intern),
            $this->gradableCriteria()->count(),
        );

        if ($submissionWarnings !== [] && ! $request->boolean('confirmed')) {
            return redirect()->route('interns.evaluation.decision', $intern)
                ->withInput()
                ->with('submissionWarnings', $submissionWarnings);
        }

        $this->evaluationFor($intern)->update([
            ...$request->validated(),
            'status' => EvaluationStatus::Submitted,
            'submitted_at' => today(),
        ]);

        return $this->backToOverview($intern, 'Bewertung abgeschlossen. Sie liegt jetzt dem Leiter zur Prüfung vor.');
    }

    /**
     * Gibt die Bewertung frei: Der Leiter macht die Endabnahme (O26). Danach ist sie für alle gesperrt.
     *
     * Wer freigeben darf, regelt InternPolicy::approve. Das Datum setzt die Anwendung.
     * Es gibt keine Eingaben, deshalb auch keinen eigenen Request.
     */
    public function approve(Intern $intern): RedirectResponse
    {
        Gate::authorize('approve', $intern);

        $intern->evaluation->update([
            'status' => EvaluationStatus::Approved,
            'final_review_date' => today(),
        ]);

        return $this->backToOverview($intern, 'Bewertung freigegeben.');
    }

    /**
     * Gemeinsamer Teil aller Abschnittsseiten: Berechtigung prüfen und Daten laden.
     *
     * @param  array<string, mixed>  $data
     */
    private function sectionView(string $view, Intern $intern, array $data = []): View
    {
        Gate::authorize('evaluate', $intern);

        $intern->loadMissing(['mentor', 'internshipType', 'evaluation.scores.criterion']);

        return view($view, [
            'intern' => $intern,
            'evaluation' => $intern->evaluation,
            ...$data,
        ]);
    }

    /**
     * Speichert eine Einzelnote: 1 bis 4 oder n.b. Null löscht sie wieder, das heißt „offen“
     * bei den Kriterien und „berechnet“ beim Prüfblick.
     */
    private function saveScore(Evaluation $evaluation, int $criterionId, ?string $value): void
    {
        if ($value === null) {
            $evaluation->scores()->where('criterion_id', $criterionId)->delete();

            return;
        }

        $notObserved = $value === UpdateScoresRequest::NOT_OBSERVED;

        $evaluation->scores()->updateOrCreate(
            ['criterion_id' => $criterionId],
            ['grade' => $notObserved ? null : (int) $value, 'not_observed' => $notObserved],
        );
    }

    /**
     * Den Eichteil gibt es nur bei Zielgruppen mit has_calibration, laut O28 alle mit Noten
     * (Azubi-Anwärter, Festanstellung / Dual-Studium, Praxissemester). Für die anderen gibt es die Seite nicht.
     */
    private function ensureCalibrationApplies(Intern $intern): void
    {
        abort_unless($intern->internshipType->has_calibration, 404);
    }

    /**
     * Einzelnoten gibt es nur bei Zielgruppen mit Noten. Bei Schülerpraktikum und Orientierung gibt es die Seite nicht.
     */
    private function ensureGradingApplies(Intern $intern): void
    {
        abort_unless($intern->internshipType->is_graded, 404);
    }

    /**
     * Etappen gibt es nur bei Zielgruppen, für die welche angelegt sind (O41). Für alle anderen gibt es die Seite nicht.
     */
    private function ensureProgressApplies(Intern $intern): void
    {
        abort_if($intern->internshipType->milestones->isEmpty(), 404);
    }

    /**
     * Die Bewertung des Praktikanten. Gibt es noch keine, wird sie angelegt.
     */
    private function evaluationFor(Intern $intern): Evaluation
    {
        return $intern->evaluation()->firstOrCreate();
    }

    /**
     * Zurück zur Übersicht der Bewertung, mit einer Meldung.
     */
    private function backToOverview(Intern $intern, string $message): RedirectResponse
    {
        return redirect()->route('interns.evaluation.show', $intern)->with('status', $message);
    }

    /**
     * Wo die Bewertung im Ablauf steht (O26), z. B. „zur Prüfung seit 30.10.2026, für den Betreuer gesperrt“.
     */
    private function workflowStatus(?Evaluation $evaluation): string
    {
        return match ($evaluation?->status ?? EvaluationStatus::InProgress) {
            EvaluationStatus::InProgress => EvaluationStatus::InProgress->label(),
            EvaluationStatus::Submitted => 'zur Prüfung seit '.$evaluation->submitted_at?->format('d.m.Y').', für den Betreuer gesperrt',
            EvaluationStatus::Approved => 'freigegeben am '.$evaluation->final_review_date?->format('d.m.Y').', für alle gesperrt',
        };
    }

    /**
     * Stand des Eichteils mit Prüfblick, z. B. „2 von 3 Fehlern gefunden · Prüfblick 3“.
     */
    private function calibrationStatus(Intern $intern, EvaluationResult $result): string
    {
        if (! $intern->internshipType->has_calibration) {
            return 'entfällt für diese Zielgruppe';
        }

        $evaluation = $intern->evaluation;
        $answers = collect([
            $evaluation?->found_error_obvious,
            $evaluation?->found_error_edge_case,
            $evaluation?->found_error_illogical,
        ])->reject(fn (?bool $answer) => $answer === null);

        if ($answers->isEmpty()) {
            $status = 'noch nicht ausgefüllt';
        } else {
            $status = $answers->filter()->count().' von 3 Fehlern gefunden';

            if ($answers->count() < 3) {
                $status .= ' ('.$answers->count().' von 3 beantwortet)';
            }
        }

        if ($result->calibrationGradeIsOverridden()) {
            return $status.' · Prüfblick von Hand: '.$result->calibrationOverrideLabel().' (berechnet: '.($result->calibrationGrade() ?? '–').')';
        }

        if ($result->calibrationGrade() !== null) {
            return $status.' · Prüfblick '.$result->calibrationGrade();
        }

        return $status;
    }

    /**
     * Stand der Belegkarte, z. B. „6 von 10 Tageskarten“, ab 3 Wochen dazu „· 2 von 7 Wochenkarten“.
     */
    private function observationsStatus(Intern $intern): string
    {
        $dailyCardCount = $intern->evaluation?->dailyCards->count() ?? 0;
        $weeklyCardCount = $intern->evaluation?->weeklyCards->count() ?? 0;
        $weeklyCardWeekCount = count($intern->weeklyCardWeeks());

        if ($dailyCardCount === 0 && $weeklyCardCount === 0) {
            return 'noch nicht ausgefüllt';
        }

        $status = $dailyCardCount.' von '.$intern->maxDailyCards().' Tageskarten';

        if ($weeklyCardWeekCount > 0) {
            $status .= ' · '.$weeklyCardCount.' von '.$weeklyCardWeekCount.' Wochenkarten';
        }

        return $status;
    }

    /**
     * Stand der Etappen, z. B. „3 von 7 erreicht“, ohne Bewertung „0 von 7 erreicht“.
     */
    private function progressStatus(Intern $intern): string
    {
        $reached = $intern->evaluation?->milestones->count() ?? 0;

        return "{$reached} von {$intern->internshipType->milestones->count()} erreicht";
    }

    /**
     * Stand der Einzelnoten, z. B. „15 von 15 Kriterien bewertet, davon 1× n.b.“, ohne den Prüfblick (manualScores).
     */
    private function scoresStatus(?Evaluation $evaluation): string
    {
        $scores = $this->manualScores($evaluation);

        if ($scores->isEmpty()) {
            return 'noch nicht ausgefüllt';
        }

        $status = $scores->count().' von '.$this->gradableCriteria()->count().' Kriterien bewertet';
        $notObservedCount = $scores->where('not_observed', true)->count();

        return $notObservedCount > 0 ? $status.', davon '.$notObservedCount.'× n.b.' : $status;
    }

    /**
     * Die Einzelnoten der von Hand bewerteten Kriterien (Note oder n.b.).
     *
     * Ein überschriebener Prüfblick zählt nicht mit. Er ist keines der Kriterien, die von Hand bewertet werden.
     *
     * @return Collection<int, Score>
     */
    private function manualScores(?Evaluation $evaluation): Collection
    {
        return ($evaluation?->scores ?? new Collection)->reject(fn (Score $score): bool => $score->criterion->is_calculated);
    }

    /**
     * Wie viele benotbare Kriterien noch keine Note und kein n.b. haben. Bei Zielgruppen ohne Noten ist nichts offen.
     */
    private function openCriteriaCount(Intern $intern): int
    {
        if (! $intern->internshipType->is_graded) {
            return 0;
        }

        return $this->gradableCriteria()->count() - $this->manualScores($intern->evaluation)->count();
    }

    /**
     * Stand der Entscheidung, z. B. „Empfehlung: weiterverfolgen · Endabnahme am 25.09.2026“.
     *
     * Ohne Noten gibt es keine Empfehlung (O39). Dann steht dort, wie viele Fragen des Kurzbogens beantwortet sind
     * und ob die Beobachtung eingetragen ist, z. B. „2 von 4 Fragen beantwortet · Beobachtung eingetragen“ (O42).
     * Die Fragen stehen in Evaluation::SHORT_FORM_QUESTIONS, eine neue zählt dort eingetragen von selbst mit.
     */
    private function decisionStatus(Intern $intern): string
    {
        $evaluation = $intern->evaluation;
        $isGraded = $intern->internshipType->is_graded;

        $answered = 0;
        // nur null bedeutet nicht beantwortet, auch ein „nein“ (false) zählt als beantwortet
        foreach (Evaluation::SHORT_FORM_QUESTIONS as $field) {
            if ($evaluation?->$field !== null) {
                $answered++;
            }
        }
        $questionCount = count(Evaluation::SHORT_FORM_QUESTIONS);

        $parts = array_filter([
            $isGraded && $evaluation?->recommendation ? 'Empfehlung: '.$evaluation->recommendation->label() : null,
            ! $isGraded ? "{$answered} von {$questionCount} Fragen beantwortet" : null,
            ! $isGraded && filled($evaluation?->justification) ? 'Beobachtung eingetragen' : null,
            $evaluation?->final_review_date ? 'Endabnahme am '.$evaluation->final_review_date->format('d.m.Y') : null,
        ]);

        if ($parts === []) {
            return 'noch nicht entschieden';
        }

        return implode(' · ', $parts);
    }

    /**
     * Die Kriterien, die von Hand bewertet werden: aktiv und nicht berechnet (also ohne Prüfblick).
     *
     * @return Collection<int, Criterion>
     */
    private function gradableCriteria(): Collection
    {
        return Criterion::gradable()->orderBy('sort_order')->get();
    }
}
