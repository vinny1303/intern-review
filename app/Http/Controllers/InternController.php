<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInternRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InternController extends Controller
{
    /**
     * Zeigt das Formular "Praktikant anlegen".
     *
     * TODO Teil 3:
     * 1. Berechtigung prüfen: Gate::authorize('create', Intern::class)
     *    (nicht erlaubt: Laravel bricht hier mit "403 Forbidden" ab)
     * 2. Betreuer laden: alle Mitglieder der Abteilung, die der angemeldete Benutzer leitet,
     *    ohne ihn selbst, nach Namen sortiert
     * 3. Alle Praktikumsarten laden, nach Namen sortiert
     * 4. Beides an die View übergeben (statt der leeren Listen unten)
     *
     * Der angemeldete Benutzer ist $request->user().
     */
    public function create(Request $request): View
    {
        return view('interns.create', [
            'mentors' => collect(),
            'internshipTypes' => collect(),
        ]);
    }

    /**
     * Speichert den neuen Praktikanten.
     *
     * Wenn diese Methode läuft, hat StoreInternRequest Berechtigung und Eingaben schon geprüft.
     *
     * TODO Teil 3:
     * 1. Praktikanten anlegen. $request->validated() enthält nur die geprüften Felder.
     * 2. Zur Übersicht weiterleiten, mit der Meldung "Praktikant angelegt."
     *    Tipp: redirect()->route(...)->with('status', ...)
     */
    public function store(StoreInternRequest $request): RedirectResponse
    {
        return redirect()->route('dashboard');
    }
}
