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
     * Formular für eine neue Tageskarte. Das Datum ist mit heute vorbelegt, wenn heute im Praktikum liegt.
     */
    public function create(Intern $intern): View
    {
        Gate::authorize('evaluate', $intern);

        $today = today();
        $dailyCard = new DailyCard([
            'day_number' => $this->nextFreeDayNumber($intern),
            'observed_on' => $today->between($intern->start_date, $intern->end_date) ? $today : null,
        ]);

        return $this->formView($intern, $dailyCard);
    }

    /**
     * Speichert eine neue Tageskarte. Sie bekommt die kleinste freie Nummer, meist die nächste.
     */
    public function store(SaveDailyCardRequest $request, Intern $intern): RedirectResponse
    {
        $dailyCard = $intern->evaluation()->firstOrCreate()->dailyCards()->create([
            ...$request->validated(),
            'day_number' => $this->nextFreeDayNumber($intern),
        ]);

        return $this->backToObservations($intern, "Tageskarte T{$dailyCard->day_number} gespeichert.");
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
     * Speichert eine geänderte Tageskarte. Die Nummer bleibt.
     */
    public function update(SaveDailyCardRequest $request, Intern $intern, DailyCard $dailyCard): RedirectResponse
    {
        $dailyCard->update($request->validated());

        return $this->backToObservations($intern, "Tageskarte T{$dailyCard->day_number} gespeichert.");
    }

    /**
     * Löscht eine Tageskarte. Ihre Nummer ist danach wieder frei.
     */
    public function destroy(Intern $intern, DailyCard $dailyCard): RedirectResponse
    {
        Gate::authorize('evaluate', $intern);

        $dailyCard->delete();

        return $this->backToObservations($intern, "Tageskarte T{$dailyCard->day_number} gelöscht.");
    }

    /**
     * Das Formular, für eine neue wie für eine vorhandene Tageskarte.
     */
    private function formView(Intern $intern, DailyCard $dailyCard): View
    {
        $intern->load(['internshipType']);

        return view('daily-cards.form', [
            'intern' => $intern,
            'dailyCard' => $dailyCard,
            'countFields' => DailyCard::COUNT_FIELDS,
        ]);
    }

    /**
     * Die kleinste freie Nummer, z. B. 3, wenn T1, T2 und T4 vergeben sind.
     */
    private function nextFreeDayNumber(Intern $intern): int
    {
        $takenDayNumbers = $intern->dailyCards()->pluck('day_number');
        $dayNumber = 1;

        while ($takenDayNumbers->contains($dayNumber)) {
            $dayNumber++;
        }

        return $dayNumber;
    }

    /**
     * Zurück zur Seite Belegkarte, mit einer Meldung.
     */
    private function backToObservations(Intern $intern, string $message): RedirectResponse
    {
        return redirect()->route('interns.evaluation.observations', $intern)->with('status', $message);
    }
}
