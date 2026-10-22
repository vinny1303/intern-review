<x-layout :title="'Belegkarte: '.$intern->full_name">
    <p><a href="{{ route('interns.evaluation.show', $intern) }}">← Zurück zur Bewertung</a></p>

    <h1>Belegkarte</h1>
    <x-intern-header :intern="$intern" compact />

    <p>Am letzten Tag auszählen: An wie vielen Tagen wurde beobachtet, und wie oft kam es vor?</p>

    {{-- Speichern folgt im nächsten Schritt. --}}
    <form onsubmit="return false">
        @foreach ([
            'observation_days' => 'Beobachtungstage',
            'asked_unprompted_count' => 'NF – von selbst nachgefragt',
            'self_tested_count' => 'TE – vor Fertigmeldung selbst getestet, Sonderfall benannt',
            'needed_push_count' => 'AN – musste angeschoben werden',
            'talked_to_colleagues_count' => 'KO – fachlich mit Kollegen geredet',
            'found_own_errors_count' => 'SF – Fehler selbst gefunden, ohne Hinweis',
            'extra_initiative_count' => 'EI – ergänzt oder verbessert, ohne dass es dran stand',
        ] as $field => $label)
            <label for="{{ $field }}">{{ $label }}</label>
            <input id="{{ $field }}" type="number" name="{{ $field }}" min="0" max="255" value="{{ $evaluation?->$field }}">
        @endforeach

        <p class="muted">TE-Anteil und AN je Tag werden daraus berechnet (folgt mit der Auswertung).</p>

        <button type="submit" disabled>Speichern</button>
        <p class="muted">Speichern folgt im nächsten Schritt.</p>
    </form>
</x-layout>
