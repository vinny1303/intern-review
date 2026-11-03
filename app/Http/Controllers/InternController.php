<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInternRequest;
use App\Http\Requests\UpdateInternRequest;
use App\Models\Intern;
use App\Models\InternshipDuration;
use App\Models\InternshipType;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use LogicException;

/**
 * Praktikanten anlegen und ihre Kopfdaten bearbeiten (F2). Das darf nur der Abteilungsleiter
 * (InternPolicy::create und InternPolicy::update).
 */
class InternController extends Controller
{
    /**
     * Zeigt das Formular "Praktikant anlegen".
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Intern::class);

        return view('interns.create', [
            'intern' => new Intern,
            ...$this->formOptions($request->user()),
        ]);
    }

    /**
     * Speichert den neuen Praktikanten.
     *
     * Berechtigung und Eingaben hat StoreInternRequest schon geprüft. Ohne eingetragenes
     * "bis" (alle Zielgruppen außer dem Praxissemester) wird es aus von + Dauer berechnet.
     */
    public function store(StoreInternRequest $request): RedirectResponse
    {
        $intern = new Intern($request->validated());
        $intern->end_date ??= $intern->internshipDuration->lastDayFrom($intern->start_date);
        $intern->save();

        return redirect()->route('dashboard')->with('status', 'Praktikant angelegt.');
    }

    /**
     * Zeigt das Formular "Kopfdaten bearbeiten", vorbelegt mit den bisherigen Werten.
     */
    public function edit(Request $request, Intern $intern): View
    {
        Gate::authorize('update', $intern);

        return view('interns.edit', [
            'intern' => $intern,
            ...$this->formOptions($request->user()),
        ]);
    }

    /**
     * Speichert die geänderten Kopfdaten und führt zurück zur Übersicht des Praktikanten.
     *
     * Berechtigung, Eingaben und die vorhandenen Tageskarten hat UpdateInternRequest schon geprüft.
     * Hat die Zielgruppe kein eigenes "bis", wird es neu aus von + Dauer berechnet, denn beide können sich geändert haben.
     *
     * Hat die neue Zielgruppe keine Noten, es sind aber schon welche gespeichert, sagt die Meldung,
     * dass sie nicht mehr zählen. Gelöscht werden sie nicht, falls die Zielgruppe zurückgeändert wird.
     */
    public function update(UpdateInternRequest $request, Intern $intern): RedirectResponse
    {
        // Hinweise:
        // - Neue Werte übernehmen: $intern->fill($request->validated()).
        // - Danach Zielgruppe und Dauer frisch laden: $intern->load(['internshipType', 'internshipDuration']).
        //   Sonst rechnest du womöglich mit den alten.
        // - "bis": In store() steht $intern->end_date ??= …, das heißt "nur ausrechnen, wenn noch leer".
        //   Hier ist das alte "bis" aber schon da. Ohne requires_end_date also immer neu ausrechnen.
        // - Meldung: „Kopfdaten gespeichert.“ Hat die Zielgruppe keine Noten (is_graded), es gibt aber
        //   schon Einzelnoten ($intern->evaluation?->scores()->exists()), kommt dazu:
        //   „ Diese Zielgruppe hat keine Noten, die eingetragenen Einzelnoten zählen nicht mehr.“
        // - Zurück zur Übersicht des Praktikanten: route('interns.evaluation.show', $intern), mit ->with('status', …).
        throw new LogicException('Kopfdaten speichern: noch nicht umgesetzt.');
    }

    /**
     * Die Auswahllisten des Formulars, für Anlegen und Bearbeiten gleich.
     *
     * Zur Auswahl als Betreuer stehen alle Mitglieder der eigenen Abteilung, auch der Leiter selbst (O11).
     *
     * @return array{mentors: Collection<int, User>, internshipTypes: Collection<int, InternshipType>, internshipDurations: Collection<int, InternshipDuration>}
     */
    private function formOptions(User $head): array
    {
        return [
            'mentors' => $head->ledDepartment->members()->orderBy('name')->get(),
            'internshipTypes' => InternshipType::orderBy('name')->get(),
            'internshipDurations' => InternshipDuration::orderBy('weeks')->get(),
        ];
    }
}
