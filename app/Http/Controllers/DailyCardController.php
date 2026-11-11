<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveDailyCardRequest;
use App\Models\DailyCard;
use App\Models\Intern;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Die Tageskarten der Belegkarte: anlegen, ändern und löschen.
 *
 * Die Liste der Karten zeigt die Seite Belegkarte (EvaluationController::showObservations).
 * Eine Karte aus der Adresse gehört immer zu diesem Praktikanten, sonst gibt es 404 (scopeBindings in routes/web.php).
 *
 * Wer bearbeiten darf, regelt InternPolicy::evaluate: in create, edit und destroy über Gate::authorize,
 * in store und update über authorize() in SaveDailyCardRequest.
 */
class DailyCardController extends Controller
{
    /**
     * Formular für eine neue Tageskarte. Das Datum ist mit heute vorbelegt, wenn heute ein Werktag in Woche 1 oder 2 ist.
     */
    public function create(Intern $intern): View
    {
        Gate::authorize('evaluate', $intern);

        $today = today();
        $dailyCard = new DailyCard([
            'observed_on' => $today->isWeekday() && $today->between($intern->start_date, $intern->lastDailyCardDay()) ? $today : null,
        ]);

        return $this->formView($intern, $dailyCard);
    }

    /**
     * Speichert eine neue Tageskarte. Die Nummer T1, T2, … wird nicht gespeichert, sie folgt dem Datum (DailyCard::dayNumber, O31).
     */
    public function store(SaveDailyCardRequest $request, Intern $intern): RedirectResponse
    {
        $dailyCard = $intern->evaluation()->firstOrCreate()->dailyCards()->create($request->validated());

        return $this->backToObservations($intern, "Tageskarte T{$dailyCard->dayNumber()} gespeichert.");
    }

    /**
     * Formular zum Ändern einer Tageskarte.
     */
    public function edit(Intern $intern, DailyCard $dailyCard): View
    {
        Gate::authorize('evaluate', $intern);

        return $this->formView($intern, $dailyCard);
    }

    /**
     * Speichert eine geänderte Tageskarte. Ändert sich das Datum, kann sich auch die Nummer ändern (O31).
     */
    public function update(SaveDailyCardRequest $request, Intern $intern, DailyCard $dailyCard): RedirectResponse
    {
        $dailyCard->update($request->validated());

        return $this->backToObservations($intern, "Tageskarte T{$dailyCard->dayNumber()} gespeichert.");
    }

    /**
     * Löscht eine Tageskarte. Die späteren Karten rücken danach eine Nummer vor (O31),
     * deshalb wird die Nummer für die Meldung vor dem Löschen bestimmt.
     */
    public function destroy(Intern $intern, DailyCard $dailyCard): RedirectResponse
    {
        Gate::authorize('evaluate', $intern);

        $dayNumber = $dailyCard->dayNumber();
        $dailyCard->delete();

        return $this->backToObservations($intern, "Tageskarte T{$dayNumber} gelöscht.");
    }

    /**
     * Das Formular, für eine neue wie für eine vorhandene Tageskarte.
     */
    private function formView(Intern $intern, DailyCard $dailyCard): View
    {
        $intern->load(['internshipType']);

        $countFields = $intern->internshipType->observationFields();

        return view('daily-cards.form', [
            'intern' => $intern,
            'dailyCard' => $dailyCard,
            'countFields' => $countFields,
        ]);
    }

    /**
     * Zurück zur Seite Belegkarte, mit einer Meldung.
     */
    private function backToObservations(Intern $intern, string $message): RedirectResponse
    {
        return redirect()->route('interns.evaluation.observations', $intern)->with('status', $message);
    }
}
