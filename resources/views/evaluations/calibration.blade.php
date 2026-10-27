<x-layout :title="'Eichteil und Prüfblick: '.$intern->full_name">
    <p><a href="{{ route('interns.evaluation.show', $intern) }}">← Zurück zur Bewertung</a></p>

    <h1>Eichteil und Prüfblick</h1>
    <x-intern-header :intern="$intern" compact />

    <p>Im Eichteil sind drei Fehler eingebaut. Wurde der jeweilige Fehler gefunden?</p>

    <form method="POST" action="{{ route('interns.evaluation.calibration.update', $intern) }}">
        @csrf
        @method('PUT')

        @foreach ([
            'found_error_obvious' => 'Fehler 1: offensichtlich',
            'found_error_edge_case' => 'Fehler 2: Sonderfall',
            'found_error_illogical' => 'Fehler 3: unsinnige Logik',
        ] as $field => $label)
            <fieldset>
                <legend>{{ $label }}</legend>
                <label class="mt-1 mr-5 inline-flex items-center gap-1.5 font-normal"><input type="radio" name="{{ $field }}" value="" @checked($evaluation?->$field === null)> noch offen</label>
                <label class="mt-1 mr-5 inline-flex items-center gap-1.5 font-normal"><input type="radio" name="{{ $field }}" value="1" @checked($evaluation?->$field === true)> gefunden</label>
                <label class="mt-1 mr-5 inline-flex items-center gap-1.5 font-normal"><input type="radio" name="{{ $field }}" value="0" @checked($evaluation?->$field === false)> nicht gefunden</label>
            </fieldset>
        @endforeach

        <fieldset>
            <legend>Prüfblick</legend>
            <p class="mt-1 text-gray-500">
                Im Feld steht die berechnete Note: Treffer + 1. Solange „berechnet“ gewählt ist, ändert sie sich mit den drei Fehlern oben
                (nach dem Speichern). Willst du eine andere Note, wähle sie von Hand.
            </p>
            <label for="calibration_grade">Prüfblick</label>
            <select id="calibration_grade" name="calibration_grade">
                <option value="" @selected(old('calibration_grade', $calibrationOverride) === '')>{{ $calculatedCalibrationGrade ?? '–' }} (berechnet)</option>
                @foreach (['1' => '1', '2' => '2', '3' => '3', '4' => '4', 'nb' => 'n.b.'] as $value => $label)
                    <option value="{{ $value }}" @selected((string) old('calibration_grade', $calibrationOverride) === (string) $value)>{{ $label }} (von Hand)</option>
                @endforeach
            </select>
            @error('calibration_grade')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </fieldset>

        <button type="submit">Speichern</button>
    </form>
</x-layout>
