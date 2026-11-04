<x-layout :title="'Entscheidung: '.$intern->full_name">
    <p><a href="{{ route('interns.evaluation.show', $intern) }}">← Zurück zur Bewertung</a></p>

    <h1>Entscheidung</h1>
    <x-intern-header :intern="$intern" compact />

    {{-- Nach „Bewertung abschließen“ mit Warnungen (O26). Der Button gehört über form="decision" zum Formular unten. --}}
    @if (session('submissionWarnings'))
        <section class="mb-6 border border-yellow-300 bg-yellow-50 px-4 py-3 text-yellow-900">
            <h2 class="mt-0">Wirklich abschließen?</h2>
            <ul class="list-disc pl-5">
                @foreach (session('submissionWarnings') as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
            <p class="mt-2">Danach kannst du nichts mehr ändern. Die Bewertung geht zur Prüfung an den Leiter.</p>
            <button type="submit" form="decision" formaction="{{ route('interns.evaluation.submit', $intern) }}" name="confirmed" value="1">
                Trotzdem abschließen
            </button>
        </section>
    @endif

    {{-- Ohne Noten gibt es weder Schwelle noch Vorschlag noch Empfehlung (O39). --}}
    @if ($intern->internshipType->is_graded)
        <section class="mb-6 border border-gray-200 px-4 pb-2">
            <h2 class="mt-4">Was das System ausrechnet</h2>

            @if ($openCriteriaCount > 0)
                <p class="bg-yellow-50 px-3 py-2 text-yellow-900">
                    Vorläufig: noch {{ $openCriteriaCount }} von {{ $gradableCriteriaCount }} Kriterien offen.
                    Schnitte, Schwelle und Vorschlag können sich noch ändern.
                </p>
            @endif

            <x-evaluation-summary :intern="$intern" :result="$result" with-outcome />

            <p class="mt-4 text-lg">
                <span class="font-semibold">Vorschlag:</span>
                <x-recommendation :value="$result->proposal()" />
            </p>
            <ul class="mt-2 list-disc pl-5 text-gray-500">
                <li><span class="font-medium">weiterverfolgen:</span> Die Schwelle ist erfüllt.</li>
                <li><span class="font-medium">offen:</span> Die Schwelle ist nicht erfüllt, fachlich ist es aber mindestens 2,5. Ein Grenzfall ohne klares Ja oder Nein, hier entscheidest du.</li>
                <li><span class="font-medium">nicht weiterverfolgen:</span> Die Schwelle ist nicht erfüllt, und fachlich liegt es unter 2,5.</li>
            </ul>
            <p class="text-gray-500">Der Vorschlag ist keine Entscheidung. Die Empfehlung setzt du, auch wenn sie abweicht.</p>
        </section>
    @else
        <p class="mb-6 text-gray-500">Diese Zielgruppe hat keine Noten. Schwelle, Belastbar? und Vorschlag entfallen, eine Empfehlung gibt es nicht.</p>
    @endif

    <h2>Deine Entscheidung</h2>

    <form id="decision" method="POST" action="{{ route('interns.evaluation.decision.update', $intern) }}">
        @csrf
        @method('PUT')

        @if ($intern->internshipType->is_graded)
            <label for="recommendation">Empfehlung</label>
            <select id="recommendation" name="recommendation">
                <option value="">offen</option>
                @foreach ($recommendations as $recommendation)
                    <option value="{{ $recommendation->value }}" @selected(old('recommendation', $evaluation?->recommendation?->value) === $recommendation->value)>
                        {{ $recommendation->label() }}
                    </option>
                @endforeach
            </select>
            @error('recommendation')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
            <p class="text-gray-500">„offen“ heißt noch nicht entschieden. Zum Abschließen wählst du weiterverfolgen oder nicht weiterverfolgen.</p>
        @else
            <p><span class="font-semibold">Empfehlung:</span> entfällt für diese Zielgruppe</p>
        @endif

        <label for="justification">{{ $intern->internshipType->is_graded ? 'Begründung' : 'Beobachtung' }}</label>
        <textarea id="justification" name="justification" rows="3">{{ old('justification', $evaluation?->justification) }}</textarea>
        @error('justification')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
        @if ($intern->internshipType->is_graded)
            <p class="text-gray-500">
                Pflicht, sobald eine Empfehlung gewählt ist, auch wenn sie dem Vorschlag folgt.
                Zwei Sätze: einer zur Substanz, einer zum Verhalten.
            </p>
        @else
            <p class="text-gray-500">Zum Abschließen Pflicht. Drei Sätze: Interesse, Auffassungsvermögen, Auffälligkeiten.</p>
        @endif

        <div class="flex flex-wrap gap-3">
            <button type="submit">Speichern</button>
            <button type="submit" formaction="{{ route('interns.evaluation.submit', $intern) }}">Bewertung abschließen</button>
        </div>
        <p class="mt-2 text-gray-500">
            Abschließen gibt die Bewertung zur Prüfung an den Leiter. Danach kannst du nichts mehr ändern.
        </p>
    </form>
</x-layout>
