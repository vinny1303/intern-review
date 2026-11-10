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
                <li><span class="font-medium">nicht weiterverfolgen:</span> Die Schwelle ist nicht erfüllt, und fachlich liegt es unter 2,5.</li>
            </ul>
            <p class="text-gray-500">Der Vorschlag ist keine Entscheidung. Die Empfehlung setzt du, auch wenn sie abweicht.</p>
        </section>
    @else
        <p class="mb-6 text-gray-500">Diese Zielgruppe hat keine Noten. Schwelle, Belastbar? und Vorschlag entfallen, eine Empfehlung gibt es nicht.</p>
    @endif

    <h2>{{ $intern->internshipType->is_graded ? 'Deine Entscheidung' : 'Kurzbogen' }}</h2>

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
            {{-- Kurzbogen (08, S. 6 f.; O42). Antworten als Text: '' noch offen, bei ja/nein '1' und '0'. Nach einem Fehler gilt die eben gewählte (old). --}}
            @php
                $enumAnswer = fn (string $field): string => (string) old($field, $evaluation?->$field?->value ?? '');
                $booleanAnswer = fn (string $field): string => (string) old($field, match ($evaluation?->$field) { true => '1', false => '0', default => '' });
                $radioLabel = 'mt-1 mr-5 inline-flex items-center gap-1.5 font-normal';
            @endphp

            <p><span class="font-semibold">Empfehlung:</span> entfällt für diese Zielgruppe</p>

            {{-- Gerechnet aus den Tages- und Wochenkarten, nichts einzutragen --}}
            <p>
                <span class="font-semibold">Aus der Belegkarte:</span>
                AN {{ $result->observationSum('needed_push_count') }} an {{ $result->observationDays() }} Tagen ·
                KO {{ $result->observationSum('talked_to_colleagues_count') }} ·
                NF {{ $result->observationSum('asked_unprompted_count') }}
            </p>

            <fieldset>
                <legend>Selbst getippt?</legend>
                <label class="{{ $radioLabel }}"><input type="radio" name="self_typing" value="" @checked($enumAnswer('self_typing') === '')> noch offen</label>
                @foreach ($selfTypingOptions as $option)
                    <label class="{{ $radioLabel }}"><input type="radio" name="self_typing" value="{{ $option->value }}" @checked($enumAnswer('self_typing') === $option->value)> {{ $option->label() }}</label>
                @endforeach
                @error('self_typing')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </fieldset>

            <fieldset>
                <legend>Nachgefragt, wenn es hing?</legend>
                <label class="{{ $radioLabel }}"><input type="radio" name="asked_when_stuck" value="" @checked($enumAnswer('asked_when_stuck') === '')> noch offen</label>
                @foreach ($askedWhenStuckOptions as $option)
                    <label class="{{ $radioLabel }}"><input type="radio" name="asked_when_stuck" value="{{ $option->value }}" @checked($enumAnswer('asked_when_stuck') === $option->value)> {{ $option->label() }}</label>
                @endforeach
                @error('asked_when_stuck')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </fieldset>

            <fieldset>
                <legend>Ausprobiert, was nicht in der Aufgabe stand?</legend>
                <label class="{{ $radioLabel }}"><input type="radio" name="tried_beyond_task" value="" @checked($booleanAnswer('tried_beyond_task') === '')> noch offen</label>
                <label class="{{ $radioLabel }}"><input type="radio" name="tried_beyond_task" value="1" @checked($booleanAnswer('tried_beyond_task') === '1')> ja</label>
                <label class="{{ $radioLabel }}"><input type="radio" name="tried_beyond_task" value="0" @checked($booleanAnswer('tried_beyond_task') === '0')> nein</label>
                @error('tried_beyond_task')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </fieldset>

            <fieldset>
                <legend>KI-Nutzung festgestellt?</legend>
                <label class="{{ $radioLabel }}"><input type="radio" name="ai_use_detected" value="" @checked($booleanAnswer('ai_use_detected') === '')> noch offen</label>
                <label class="{{ $radioLabel }}"><input type="radio" name="ai_use_detected" value="0" @checked($booleanAnswer('ai_use_detected') === '0')> nein</label>
                <label class="{{ $radioLabel }}"><input type="radio" name="ai_use_detected" value="1" @checked($booleanAnswer('ai_use_detected') === '1')> ja</label>
                @error('ai_use_detected')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror

                <label for="ai_switched_to">Bei ja: im Einzelfall umgeschwenkt auf</label>
                <input id="ai_switched_to" type="text" name="ai_switched_to" maxlength="255" value="{{ old('ai_switched_to', $evaluation?->ai_switched_to) }}">
                @error('ai_switched_to')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </fieldset>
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
