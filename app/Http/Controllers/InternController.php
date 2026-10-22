<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInternRequest;
use App\Models\Intern;
use App\Models\InternshipType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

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
            'durations' => StoreInternRequest::DURATIONS_IN_WEEKS,
        ]);
    }

    /**
     * Speichert den neuen Praktikanten.
     *
     * Berechtigung und Eingaben hat StoreInternRequest schon geprüft.
     */
    public function store(StoreInternRequest $request): RedirectResponse
    {
        Intern::create($request->validated());

        return redirect()->route('dashboard')->with('status', 'Praktikant angelegt.');
    }
}
