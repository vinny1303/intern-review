<x-layout title="Praktikant anlegen">
    <h1>Praktikant anlegen</h1>

    {{--
        TODO Teil 4: das Formular.

        - <form method="POST" action="{{ route('interns.store') }}"> mit @csrf
        - je Feld ein <label> und ein Eingabefeld, das "name"-Attribut ist der Spaltenname:
            name, start_date, end_date (type="date"), duration_weeks (Auswahl 1, 2, 3, 9),
            internship_type_id (Auswahl aus $internshipTypes), mentor_id (Auswahl aus $mentors),
            tasks (<textarea>), tool
        - Bei Auswahlfeldern: <select name="..."> mit <option value="{{ $x->id }}">{{ $x->name }}</option>
          in einer @foreach-Schleife
        - Unter jedem Feld die Fehlermeldung: @error('feld') <p class="error">{{ $message }}</p> @enderror
        - Eingaben nach einem Fehler behalten: value="{{ old('feld') }}"
          (bei <select>: @selected(old('feld') == $x->id) im <option>)
        - Vorbild: resources/views/login.blade.php

        Danach in resources/views/dashboard.blade.php:
        - Link "Praktikant anlegen" zu route('interns.create'), nur für Abteilungsleiter.
          Tipp: @can('create', App\Models\Intern::class) ... @endcan
        - Die Meldung nach dem Speichern anzeigen: @if (session('status')) ... @endif
    --}}

    <p><a href="{{ route('dashboard') }}">Zurück zur Übersicht</a></p>
</x-layout>
