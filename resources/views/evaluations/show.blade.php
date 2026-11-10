<x-layout :title="'Bewertung: '.$intern->full_name">
    <p><a href="{{ route('dashboard') }}">← Zurück zur Übersicht</a></p>

    <h1>Bewertung: {{ $intern->full_name }}</h1>
    <p><span class="font-semibold">Stand:</span> {{ $workflowStatus }}</p>

    @if (session('status'))
        <p class="bg-green-50 px-3 py-2 text-green-800">{{ session('status') }}</p>
    @endif

    <x-intern-header :intern="$intern" />

    {{-- Endabnahme (O26): nur für den Leiter, solange die Bewertung zur Prüfung liegt (InternPolicy::approve). --}}
    @can('approve', $intern)
        <section class="mb-6 border border-blue-200 bg-blue-50 px-4 py-3">
            <h2 class="mt-0">Endabnahme</h2>
            <p>Der Betreuer hat die Bewertung am {{ $intern->evaluation->submitted_at?->format('d.m.Y') }} abgeschlossen.</p>
            {{-- Ohne Noten gibt es weder Vorschlag noch Empfehlung, nur die Beobachtung (O39). --}}
            @if ($intern->internshipType->is_graded)
                <p class="mt-2"><span class="font-semibold">Vorschlag:</span> <x-recommendation :value="$result->proposal()" /></p>
                <p class="mt-2">
                    <span class="font-semibold">Empfehlung:</span> <x-recommendation :value="$intern->evaluation->recommendation" />
                    <x-deviation :value="$result->isDeviating()" />
                </p>
            @else
                {{-- Kurzbogen (08, S. 6 f.; O42) --}}
                @php
                    $evaluation = $intern->evaluation;
                    $yesNo = fn (?bool $answer): string => match ($answer) { true => 'ja', false => 'nein', null => '–' };
                @endphp
                <dl class="mt-2 grid grid-cols-[max-content_1fr] gap-x-6 gap-y-1">
                    <dt class="font-semibold">Selbst getippt</dt>
                    <dd>{{ $evaluation->self_typing?->label() ?? '–' }}</dd>
                    <dt class="font-semibold">Nachgefragt, wenn es hing</dt>
                    <dd>{{ $evaluation->asked_when_stuck?->label() ?? '–' }}</dd>
                    <dt class="font-semibold">Ausprobiert, was nicht in der Aufgabe stand</dt>
                    <dd>{{ $yesNo($evaluation->tried_beyond_task) }}</dd>
                    <dt class="font-semibold">KI-Nutzung festgestellt</dt>
                    <dd>
                        {{ $yesNo($evaluation->ai_use_detected) }}{{ $evaluation->ai_use_detected && $evaluation->ai_switched_to ? ', umgeschwenkt auf: '.$evaluation->ai_switched_to : '' }}
                    </dd>
                </dl>
            @endif
            <p class="mt-2"><span class="font-semibold">{{ $intern->internshipType->is_graded ? 'Begründung' : 'Beobachtung' }}:</span> {{ $intern->evaluation->justification }}</p>
            <form method="POST" action="{{ route('interns.evaluation.approve', $intern) }}">
                @csrf
                @method('PUT')
                <button type="submit">Freigeben</button>
            </form>
            <p class="mt-2 text-gray-600">Mit der Freigabe ist die Endabnahme gemacht. Danach kann niemand mehr etwas ändern.</p>
        </section>
    @endcan

    <section class="mb-6 border border-gray-200 px-4 pb-2">
        <h2 class="mt-4">Auswertung</h2>
        <p class="text-gray-500">Rechnet sich aus den Einzelnoten und der Belegkarte. n.b. zählt nicht in den Schnitt.</p>
        <x-evaluation-summary :intern="$intern" :result="$result" :with-outcome="$result->isFinal()" />

        {{-- Ohne Noten gibt es weder Belastbar? und Schwelle noch Vorschlag und Empfehlung (O39). --}}
        @if ($intern->internshipType->is_graded)
            {{-- Erst wenn der Betreuer abgeschlossen hat (EvaluationResult::isFinal), vorher wäre es oft verfrüht. --}}
            @if ($result->isFinal())
                <p class="mt-4">
                    <span class="font-semibold">Vorschlag:</span> <x-recommendation :value="$result->proposal()" />
                    · <span class="font-semibold">Empfehlung:</span> <x-recommendation :value="$intern->evaluation->recommendation" />
                    <x-deviation :value="$result->isDeviating()" />
                </p>
            @else
                <p class="text-gray-500">
                    Belastbar?, Schwelle und Vorschlag stehen hier, sobald der Betreuer abgeschlossen hat.
                    Bis dahin sieht er sie als Vorschau auf der Seite Entscheidung.
                </p>
            @endif
        @endif
    </section>

    <h2>Abschnitte</h2>

    <table>
        <thead>
            <tr>
                <th>Abschnitt</th>
                <th>Stand</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sections as $section)
                <tr>
                    <td>{{ $section['title'] }}</td>
                    <td>{{ $section['status'] }}</td>
                    <td>
                        @if ($section['route'])
                            @can('evaluate', $intern)
                                <a href="{{ route($section['route'], $intern) }}">Bearbeiten</a>
                            @endcan
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</x-layout>
