@php($heading = $dailyCard->exists ? 'Tageskarte T'.$dailyCard->day_number.' bearbeiten' : 'Neue Tageskarte T'.$dailyCard->day_number)

<x-layout :title="$heading.': '.$intern->full_name">
    <p><a href="{{ route('interns.evaluation.observations', $intern) }}">← Zurück zur Belegkarte</a></p>

    <h1>{{ $heading }}</h1>
    <x-intern-header :intern="$intern" compact />

    <form method="POST" action="{{ $dailyCard->exists ? route('interns.evaluation.daily-cards.update', [$intern, $dailyCard]) : route('interns.evaluation.daily-cards.store', $intern) }}">
        @csrf
        @if ($dailyCard->exists)
            @method('PUT')
        @endif

        <label for="observed_on">Datum</label>
        <input id="observed_on" type="date" name="observed_on" required
               min="{{ $intern->start_date->format('Y-m-d') }}" max="{{ $intern->end_date->min(today())->format('Y-m-d') }}"
               value="{{ old('observed_on', $dailyCard->observed_on?->format('Y-m-d')) }}">
        @error('observed_on')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <p class="text-gray-500">Wie oft kam es heute vor? 0 heißt „kein Strich“. TE wird nur angekreuzt.</p>

        <div class="grid gap-x-6 sm:grid-cols-2">
            @foreach ($countFields as $field => ['code' => $code, 'meaning' => $meaning, 'max' => $max])
                <div>
                    {{-- Höchstwert 1 heißt ja oder nein: ein Häkchen statt einer Zahl (TE, O15) --}}
                    @if ($max === 1)
                        <label for="{{ $field }}" class="flex items-start gap-2">
                            <input id="{{ $field }}" type="checkbox" name="{{ $field }}" value="1" class="mt-1" @checked(old($field, $dailyCard->$field) == 1)>
                            <span>{{ $code }} – {{ $meaning }}</span>
                        </label>
                    @else
                        <label for="{{ $field }}">{{ $code }} – {{ $meaning }}</label>
                        <input id="{{ $field }}" type="number" name="{{ $field }}" min="0" max="{{ $max }}" value="{{ old($field, $dailyCard->$field) }}">
                    @endif
                    @error($field)
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </div>

        <label for="note">Was ist heute aufgefallen? (ein Satz)</label>
        <textarea id="note" name="note" rows="2" maxlength="500">{{ old('note', $dailyCard->note) }}</textarea>
        @error('note')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <button type="submit">Speichern</button>
    </form>
</x-layout>
