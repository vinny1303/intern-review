<x-layout :title="'Entscheidung: '.$intern->full_name">
    <p><a href="{{ route('interns.evaluation.show', $intern) }}">← Zurück zur Bewertung</a></p>

    <h1>Entscheidung</h1>
    <x-intern-header :intern="$intern" compact />

    <p class="muted">Der berechnete Vorschlag erscheint hier, sobald die Auswertung fertig ist. Er ist keine Entscheidung.</p>

    {{-- Speichern folgt im nächsten Schritt. --}}
    <form onsubmit="return false">
        <label for="recommendation">Empfehlung</label>
        <select id="recommendation" name="recommendation">
            <option value="">noch nicht entschieden</option>
            @foreach ($recommendations as $recommendation)
                <option value="{{ $recommendation->value }}" @selected($evaluation?->recommendation === $recommendation)>
                    {{ $recommendation->label() }}
                </option>
            @endforeach
        </select>

        <label for="justification">Begründung (zwei Sätze)</label>
        <textarea id="justification" name="justification" rows="3">{{ $evaluation?->justification }}</textarea>
        <p class="muted">Weicht die Empfehlung vom Vorschlag ab, gehört der Grund hier hinein.</p>

        <label for="final_review_date">Endabnahme am</label>
        <input id="final_review_date" type="date" name="final_review_date" value="{{ $evaluation?->final_review_date?->format('Y-m-d') }}">

        <button type="submit" disabled>Speichern</button>
        <p class="muted">Speichern folgt im nächsten Schritt.</p>
    </form>
</x-layout>
