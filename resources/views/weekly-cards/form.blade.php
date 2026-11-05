@php($heading = $weeklyCard->exists ? 'Wochenkarte W'.$weeklyCard->week.' bearbeiten' : 'Neue Wochenkarte')

<x-layout :title="$heading.': '.$intern->full_name">
    <p><a href="{{ route('interns.evaluation.observations', $intern) }}">← Zurück zur Belegkarte</a></p>

    <h1>{{ $heading }}</h1>
    <x-intern-header :intern="$intern" compact />

    <form method="POST" action="{{ $weeklyCard->exists ? route('interns.evaluation.weekly-cards.update', [$intern, $weeklyCard]) : route('interns.evaluation.weekly-cards.store', $intern) }}">
        @csrf
        @if ($weeklyCard->exists)
            @method('PUT')
        @endif

        <label for="week">Woche</label>
        <select id="week" name="week" required>
            <option value="">Bitte wählen</option>
            @foreach ($weeks as $week)
                <option value="{{ $week }}" @selected(old('week', $weeklyCard->week) == $week)>
                    W{{ $week }} (ab {{ $intern->weekStartsOn($week)->format('d.m.Y') }})
                </option>
            @endforeach
        </select>
        @error('week')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <p class="text-gray-500">
            Im Wochengespräch am Freitag: Je Kürzel, an wie vielen Tagen der Woche es vorkam, 0 bis {{ App\Models\WeeklyCard::MAX_DAYS_PER_WEEK }}.
        </p>

        {{-- Je Kürzel die Zahl der Tage, nicht ein Häkchen wie bei der Tageskarte: „je Woche gezählt“ (09) --}}
        <div class="grid gap-x-6 sm:grid-cols-2">
            @foreach ($countFields as $field => ['code' => $code, 'meaning' => $meaning])
                <div>
                    <label for="{{ $field }}">{{ $code }} – {{ $meaning }}</label>
                    <input id="{{ $field }}" type="number" name="{{ $field }}" min="0" max="{{ App\Models\WeeklyCard::MAX_DAYS_PER_WEEK }}"
                           value="{{ old($field, $weeklyCard->$field) }}">
                    @error($field)
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </div>

        <label for="note">Was aufgefallen ist (ein bis zwei Sätze)</label>
        <textarea id="note" name="note" rows="2" maxlength="500">{{ old('note', $weeklyCard->note) }}</textarea>
        @error('note')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror

        {{-- Nur beim Praxissemester: aus dem Projekt statt aus der Beobachtung, die Zahlen stehen in den Merge Requests (09) --}}
        @if ($intern->internshipType->has_review_findings)
            <h2>Aus dem Projekt</h2>
            <p class="text-gray-500">Die Zahlen stehen in den Merge Requests.</p>

            <label for="closed_tickets_count">Tickets abgeschlossen</label>
            <input id="closed_tickets_count" type="number" name="closed_tickets_count" min="0"
                   value="{{ old('closed_tickets_count', $weeklyCard->closed_tickets_count) }}">
            @error('closed_tickets_count')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror

            <p class="mt-4 font-semibold">Reviewbefunde</p>
            <div class="grid grid-cols-3 gap-x-6 sm:grid-cols-6">
                @foreach ($reviewFields as $field => ['code' => $code, 'meaning' => $meaning])
                    <div>
                        <label for="{{ $field }}" title="{{ $meaning }}">{{ $code }}</label>
                        <input id="{{ $field }}" type="number" name="{{ $field }}" min="0" value="{{ old($field, $weeklyCard->$field) }}">
                        @error($field)
                            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>
            <p class="text-gray-500">A Aufbau · W wiederholt · was D und S bedeuten, ist noch offen (O17).</p>
        @endif

        <button type="submit">Speichern</button>
    </form>
</x-layout>
