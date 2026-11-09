{{-- Die Nummer ergibt sich aus dem Datum (O31). Bei einer neuen Karte steht sie erst nach dem Speichern fest. --}}
@php($heading = $dailyCard->exists ? 'Tageskarte T'.$dailyCard->dayNumber().' bearbeiten' : 'Neue Tageskarte')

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
               min="{{ $intern->start_date->format('Y-m-d') }}" max="{{ $intern->lastDailyCardDay()->min(today())->format('Y-m-d') }}"
               value="{{ old('observed_on', $dailyCard->observed_on?->format('Y-m-d')) }}">
        <p class="text-gray-500">Montag bis Freitag, in Woche 1 oder 2 des Praktikums.</p>
        @error('observed_on')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <p class="text-gray-500">Was kam heute vor? Ankreuzen, was du beobachtet hast. Nichts gesehen heißt: kein Kreuz.</p>

        {{-- Je Kürzel ein Häkchen, keine Anzahl (O15) --}}
        <div class="grid gap-x-6 sm:grid-cols-2">
            @foreach ($countFields as $field => ['code' => $code, 'meaning' => $meaning])
                <div>
                    <label for="{{ $field }}" class="flex items-start gap-2">
                        <input id="{{ $field }}" type="checkbox" name="{{ $field }}" value="1" class="mt-1" @checked(old($field, $dailyCard->$field) == 1)>
                        <span>{{ $code }} – {{ $meaning }}</span>
                    </label>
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
