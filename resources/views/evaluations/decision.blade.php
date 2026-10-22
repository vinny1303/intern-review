<x-layout :title="'Entscheidung: '.$intern->full_name">
    <p><a href="{{ route('interns.evaluation.show', $intern) }}">← Zurück zur Bewertung</a></p>

    <h1>Entscheidung</h1>
    <x-intern-header :intern="$intern" compact />

    <p class="muted">Der berechnete Vorschlag erscheint hier, sobald die Auswertung fertig ist. Er ist keine Entscheidung.</p>

    <form method="POST" action="{{ route('interns.evaluation.decision.update', $intern) }}">
        @csrf
        @method('PUT')

        <label for="recommendation">Empfehlung</label>
        <select id="recommendation" name="recommendation">
            <option value="">noch nicht entschieden</option>
            @foreach ($recommendations as $recommendation)
                <option value="{{ $recommendation->value }}" @selected(old('recommendation', $evaluation?->recommendation?->value) === $recommendation->value)>
                    {{ $recommendation->label() }}
                </option>
            @endforeach
        </select>
        @error('recommendation')
            <p class="error">{{ $message }}</p>
        @enderror

        <label for="justification">Begründung (zwei Sätze)</label>
        <textarea id="justification" name="justification" rows="3">{{ old('justification', $evaluation?->justification) }}</textarea>
        @error('justification')
            <p class="error">{{ $message }}</p>
        @enderror
        <p class="muted">Weicht die Empfehlung vom Vorschlag ab, gehört der Grund hier hinein.</p>

        <label for="final_review_date">Endabnahme am</label>
        <input id="final_review_date" type="date" name="final_review_date" value="{{ old('final_review_date', $evaluation?->final_review_date?->format('Y-m-d')) }}">
        @error('final_review_date')
            <p class="error">{{ $message }}</p>
        @enderror

        <button type="submit">Speichern</button>
    </form>
</x-layout>
