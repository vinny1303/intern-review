<x-layout :title="'Eichteil: '.$intern->full_name">
    <p><a href="{{ route('interns.evaluation.show', $intern) }}">← Zurück zur Bewertung</a></p>

    <h1>Eichteil</h1>
    <x-intern-header :intern="$intern" compact />

    <p>Im Eichteil sind drei Fehler eingebaut. Wurde der jeweilige Fehler gefunden?</p>

    {{-- Speichern folgt im nächsten Schritt. --}}
    <form onsubmit="return false">
        @foreach ([
            'found_error_obvious' => 'Fehler 1: offensichtlich',
            'found_error_edge_case' => 'Fehler 2: Sonderfall',
            'found_error_illogical' => 'Fehler 3: unsinnige Logik',
        ] as $field => $label)
            <fieldset>
                <legend>{{ $label }}</legend>
                <label class="inline"><input type="radio" name="{{ $field }}" value="" @checked($evaluation?->$field === null)> noch offen</label>
                <label class="inline"><input type="radio" name="{{ $field }}" value="1" @checked($evaluation?->$field === true)> gefunden</label>
                <label class="inline"><input type="radio" name="{{ $field }}" value="0" @checked($evaluation?->$field === false)> nicht gefunden</label>
            </fieldset>
        @endforeach

        <button type="submit" disabled>Speichern</button>
        <p class="muted">Speichern folgt im nächsten Schritt.</p>
    </form>
</x-layout>
