<?php

namespace App\Http\Controllers;

use App\Enums\CriterionArea;
use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationStatus;
use App\Http\Requests\SubmitEvaluationRequest;
use App\Http\Requests\UpdateCalibrationRequest;
use App\Http\Requests\UpdateDecisionRequest;
use App\Http\Requests\UpdateScoresRequest;
use App\Models\Criterion;
use App\Models\DailyCard;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\Score;
use App\Services\EvaluationResult;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use LogicException;

/**
 * Die Bewertung eines Praktikanten: eine Übersicht und je Abschnitt eine Seite zum Ausfüllen.
 *
 * Jeder Abschnitt hat eine edit-Methode (Formular anzeigen) und eine update-Methode (speichern).
 * Ausnahme ist die Belegkarte: Sie listet die Tageskarten, die der DailyCardController einzeln speichert.
 * Die Bewertung wird beim ersten Speichern automatisch angelegt.
 */
class EvaluationController extends Controller
{
    /**
     * Übersicht: Kopfdaten, Auswertung und Stand der einzelnen Abschnitte.
     */
    public function show(Intern $intern): View
    {
        Gate::authorize('view', $intern);

        $intern->load(['mentor', 'internshipType', 'internshipDuration', 'evaluation.scores.criterion', 'evaluation.dailyCards']);

        $evaluation = $intern->evaluation;
        $result = $intern->evaluationResult();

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
                ['title' => 'Einzelnoten', 'status' => $this->scoresStatus($evaluation), 'route' => 'interns.evaluation.scores'],
                ['title' => 'Entscheidung', 'status' => $this->decisionStatus($evaluation), 'route' => 'interns.evaluation.decision'],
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
     * Abschnitt Belegkarte: die Tageskarten T1, T2, … mit Links zum Anlegen, Ändern und Löschen,
     * darunter die Auszählung (Summen, Beobachtungstage, TE-Anteil, AN je Tag).
     */
    public function showObservations(Intern $intern): View
    {
        $intern->load(['internshipDuration', 'evaluation.dailyCards']);

        return $this->sectionView('evaluations.observations', $intern, [
            'dailyCards' => $intern->evaluation?->dailyCards ?? collect(),
            'maxDailyCards' => $intern->internshipDuration->maxDailyCards(),
            'countFields' => DailyCard::COUNT_FIELDS,
            'result' => $intern->evaluationResult(),
        ]);
    }

    /**
     * Abschnitt Einzelnoten: je Kriterium 1 bis 4 oder n.b., gruppiert nach Bereich.
     */
    public function editScores(Intern $intern): View
    {
        return $this->sectionView('evaluations.scores', $intern, [
            'criteriaByArea' => $this->gradableCriteria()->groupBy(fn (Criterion $criterion) => $criterion->area->value),
            'areas' => CriterionArea::cases(),
            'scoresByCriterion' => $intern->evaluation?->scores->keyBy('criterion_id') ?? collect(),
        ]);
    }

    /**
     * Speichert den Abschnitt Einzelnoten.
     *
     * Je Kriterium: Note oder n.b. speichern, "offen" löscht eine vorhandene Einzelnote.
     */
    public function updateScores(UpdateScoresRequest $request, Intern $intern): RedirectResponse
    {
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
     *
     * Sind noch Kriterien offen, ist der Vorschlag vorläufig. Die Seite zeigt dann, wie viele fehlen.
     */
    public function editDecision(Intern $intern): View
    {
        $intern->load(['internshipType', 'evaluation.scores.criterion', 'evaluation.dailyCards']);

        return $this->sectionView('evaluations.decision', $intern, [
            'recommendations' => EvaluationRecommendation::cases(),
            'result' => $intern->evaluationResult(),
            'gradableCriteriaCount' => $this->gradableCriteria()->count(),
            'openCriteriaCount' => $this->openCriteriaCount($intern),
        ]);
    }

    /**
     * Speichert den Abschnitt Entscheidung.
     */
    public function updateDecision(UpdateDecisionRequest $request, Intern $intern): RedirectResponse
    {
        $this->evaluationFor($intern)->update($request->validated());

        return $this->backToOverview($intern, 'Entscheidung gespeichert.');
    }

    /**
     * Schließt die Bewertung ab (O26): Der Betreuer gibt sie zur Prüfung an den Leiter. Danach ist sie für ihn gesperrt.
     *
     * Ablauf:
     * 1. Warnungen holen: EvaluationResult::submissionWarnings() mit den offenen und allen benotbaren Kriterien.
     * 2. Gibt es Warnungen und hat der Betreuer nicht bestätigt: zurück zur Entscheidung, mit seinen Eingaben
     *    und den Warnungen unter „submissionWarnings“. Die Seite zeigt sie dann mit „Trotzdem abschließen“.
     * 3. Sonst Empfehlung und Begründung speichern, Status „zur Prüfung“ und submitted_at auf heute setzen.
     * 4. Zurück zur Übersicht mit „Bewertung abgeschlossen. Sie liegt jetzt dem Leiter zur Prüfung vor.“
     *
     * Dass Empfehlung und Begründung da sind und die Bewertung noch in Arbeit ist, hat SubmitEvaluationRequest schon geprüft.
     */
    public function submit(SubmitEvaluationRequest $request, Intern $intern): RedirectResponse
    {
        $intern->load(['internshipType', 'evaluation.scores.criterion', 'evaluation.dailyCards']);

        // mögliche Warnungen holen
        $submissionWarnings = $intern->evaluationResult()->submissionWarnings(
            $this->openCriteriaCount($intern),
            $this->gradableCriteria()->count(),
        );

        // falls Warnungen aufgetreten sind
        if ($submissionWarnings !== [] && (! $request->boolean('confirmed'))) {
            return redirect()->route('interns.evaluation.decision', $intern)
                ->withInput()
                ->with('submissionWarnings', $submissionWarnings);
        }

        // Submission in der Datenbank speichern
        $this->evaluationFor($intern)->update([
            ...$request->validated(),
            'status' => EvaluationStatus::Submitted,
            'submitted_at' => today(),
        ]);

        return $this->backToOverview($intern, 'Bewertung abgeschlossen. Sie liegt jetzt dem Leiter zur Prüfung vor.');
    }

    /**
     * Gibt die Bewertung frei (O26): Der Leiter macht die Endabnahme. Danach ist sie für alle gesperrt.
     *
     * Ablauf:
     * 1. Prüfen, ob der Benutzer freigeben darf (InternPolicy::approve). Sonst 403.
     * 2. Status „freigegeben“ und final_review_date auf heute setzen.
     * 3. Zurück zur Übersicht mit „Bewertung freigegeben.“
     *
     * Es gibt keine Eingaben, deshalb auch keinen eigenen Request. Der Button schickt nur das Formular ab.
     */
    public function approve(Intern $intern): RedirectResponse
    {
        // Hinweise:
        // - Berechtigung zuerst, so wie show() mit Gate::authorize('view', $intern) anfängt.
        // - Die Bewertung gibt es hier immer schon, sie liegt ja zur Prüfung: $intern->evaluation->update([...]).
        // - Status und Datum wie in submit(), nur mit EvaluationStatus::Approved und final_review_date.
        throw new LogicException('Freigeben: noch nicht umgesetzt.');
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
     * Speichert eine Einzelnote: 1 bis 4 oder n.b. Null löscht sie wieder, das heißt "offen"
     * bei den Kriterien und "berechnet" beim Prüfblick.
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
     * Den Eichteil gibt es nur bei Zielgruppen mit Eichteil (Festanstellung, Praxissemester).
     * Für alle anderen gibt es die Seite nicht.
     */
    private function ensureCalibrationApplies(Intern $intern): void
    {
        abort_unless($intern->internshipType->has_calibration, 404);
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
     * Wo die Bewertung im Ablauf steht (O26), z. B. "zur Prüfung seit 30.10.2026, für den Betreuer gesperrt".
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
     * Stand des Eichteils mit Prüfblick, z. B. "2 von 3 Fehlern gefunden · Prüfblick 3".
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
     * Stand der Belegkarte, z. B. "6 von 10 Tageskarten".
     */
    private function observationsStatus(Intern $intern): string
    {
        $dailyCardCount = $intern->evaluation?->dailyCards->count() ?? 0;

        if ($dailyCardCount === 0) {
            return 'noch nicht ausgefüllt';
        }

        return $dailyCardCount.' von '.$intern->internshipDuration->maxDailyCards().' Tageskarten';
    }

    /**
     * Stand der Einzelnoten, z. B. "15 von 15 Kriterien bewertet, davon 1× n.b.".
     *
     * Ein überschriebener Prüfblick zählt nicht mit. Er ist keines der Kriterien, die von Hand bewertet werden.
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
     * Stand der Entscheidung, z. B. "Empfehlung: weiterverfolgen · Endabnahme am 25.09.2026".
     */
    private function decisionStatus(?Evaluation $evaluation): string
    {
        $parts = array_filter([
            $evaluation?->recommendation ? 'Empfehlung: '.$evaluation->recommendation->label() : null,
            $evaluation?->final_review_date ? 'Endabnahme am '.$evaluation->final_review_date->format('d.m.Y') : null,
        ]);

        return $parts === [] ? 'noch nicht entschieden' : implode(' · ', $parts);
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
