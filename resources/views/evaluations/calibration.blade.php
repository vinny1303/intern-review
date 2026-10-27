<x-layout :title="'Eichteil: '.$intern->full_name">
    <p><a href="{{ route('interns.evaluation.show', $intern) }}">← Zurück zur Bewertung</a></p>

    <h1>Eichteil</h1>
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
                Rechnet sich beim Speichern aus den drei Fehlern: Treffer + 1. Nur wenn du einen anderen Wert vergeben willst, hier von Hand wählen.
            </p>
            <label for="calibration_grade">Prüfblick überschreiben</label>
            <select id="calibration_grade" name="calibration_grade">
                <option value="" @selected(old('calibration_grade', $calibrationOverride) === '')>nicht überschreiben (berechnet: {{ $calculatedCalibrationGrade ?? '–' }})</option>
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
