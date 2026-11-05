<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveWeeklyCardRequest;
use App\Models\DailyCard;
use App\Models\Intern;
use App\Models\WeeklyCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Die Wochenkarten der Belegkarte (ab W3, 09 S. 2): anlegen, ändern und löschen. Aufgebaut wie DailyCardController.
 *
 * Die Liste der Karten zeigt die Seite Belegkarte (EvaluationController::showObservations).
 * Eine Karte aus der Adresse gehört immer zu diesem Praktikanten, sonst gibt es 404 (scopeBindings in routes/web.php).
 *
 * Wer bearbeiten darf, regelt InternPolicy::evaluate: in create, edit und destroy über Gate::authorize,
 * in store und update über authorize() in SaveWeeklyCardRequest.
 */
class WeeklyCardController extends Controller
{
    /**
     * Formular für eine neue Wochenkarte. Vorgewählt ist die erste Woche, die schon begonnen hat und noch keine Karte hat.
     *
     * Bei Praktika bis 2 Wochen gibt es keine Wochenkarten, dann 404.
     */
    public function create(Intern $intern): View
    {
        Gate::authorize('evaluate', $intern);
        abort_if($intern->internshipDuration->weeklyCardWeeks() === [], 404);

        $weeklyCard = new WeeklyCard(['week' => $this->selectableWeeks($intern)[0] ?? null]);

        return $this->formView($intern, $weeklyCard);
    }

    /**
     * Speichert eine neue Wochenkarte.
     */
    public function store(SaveWeeklyCardRequest $request, Intern $intern): RedirectResponse
    {
        $weeklyCard = $intern->evaluation()->firstOrCreate()->weeklyCards()->create($request->validated());

        return $this->backToObservations($intern, "Wochenkarte W{$weeklyCard->week} gespeichert.");
    }

    /**
     * Formular zum Ändern einer Wochenkarte.
     */
    public function edit(Intern $intern, WeeklyCard $weeklyCard): View
    {
        Gate::authorize('evaluate', $intern);

        return $this->formView($intern, $weeklyCard);
    }

    /**
     * Speichert eine geänderte Wochenkarte.
     */
    public function update(SaveWeeklyCardRequest $request, Intern $intern, WeeklyCard $weeklyCard): RedirectResponse
    {
        $weeklyCard->update($request->validated());

        return $this->backToObservations($intern, "Wochenkarte W{$weeklyCard->week} gespeichert.");
    }

    /**
     * Löscht eine Wochenkarte. Die Woche ist danach wieder frei.
     */
    public function destroy(Intern $intern, WeeklyCard $weeklyCard): RedirectResponse
    {
        Gate::authorize('evaluate', $intern);

        $weeklyCard->delete();

        return $this->backToObservations($intern, "Wochenkarte W{$weeklyCard->week} gelöscht.");
    }

    /**
     * Das Formular, für eine neue wie für eine vorhandene Wochenkarte.
     */
    private function formView(Intern $intern, WeeklyCard $weeklyCard): View
    {
        $intern->load(['internshipType', 'internshipDuration']);

        return view('weekly-cards.form', [
            'intern' => $intern,
            'weeklyCard' => $weeklyCard,
            'weeks' => $this->selectableWeeks($intern, $weeklyCard),
            'countFields' => DailyCard::COUNT_FIELDS,
            'reviewFields' => WeeklyCard::REVIEW_FIELDS,
        ]);
    }

    /**
     * Die Wochen zur Auswahl: die schon begonnen haben und noch keine Karte haben.
     * Beim Bearbeiten gehört die Woche der Karte selbst dazu.
     *
     * @return list<int>
     */
    private function selectableWeeks(Intern $intern, ?WeeklyCard $currentCard = null): array
    {
        $takenWeeks = $intern->weeklyCards()
            ->when($currentCard?->exists, fn ($query) => $query->whereKeyNot($currentCard->id))
            ->pluck('week')
            ->all();

        return array_values(array_filter(
            $intern->internshipDuration->weeklyCardWeeks(),
            fn (int $week): bool => ! in_array($week, $takenWeeks, true) && ! $intern->weekStartsOn($week)->isAfter(today()),
        ));
    }

    /**
     * Zurück zur Seite Belegkarte, mit einer Meldung.
     */
    private function backToObservations(Intern $intern, string $message): RedirectResponse
    {
        return redirect()->route('interns.evaluation.observations', $intern)->with('status', $message);
    }
}
