<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInternRequest;
use App\Models\Intern;
use App\Models\InternshipDuration;
use App\Models\InternshipType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Praktikanten anlegen (F2). Das darf nur der Abteilungsleiter (InternPolicy::create).
 */
class InternController extends Controller
{
    /**
     * Zeigt das Formular "Praktikant anlegen".
     *
     * Zur Auswahl stehen alle Mitglieder der eigenen Abteilung außer dem Leiter selbst.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Intern::class);

        $head = $request->user();

        return view('interns.create', [
            'mentors' => $head->ledDepartment->members()->whereKeyNot($head->id)->orderBy('name')->get(),
            'internshipTypes' => InternshipType::orderBy('name')->get(),
            'internshipDurations' => InternshipDuration::orderBy('weeks')->get(),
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
}
