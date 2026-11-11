@props(['evaluation'])

{{-- Die Antworten des Kurzbogens bei Zielgruppen ohne Noten (08, S. 6 f.; O42), für Endabnahme und Übersicht. Leer zeigt einen Strich. --}}
@php
    $yesNo = fn (?bool $answer): string => match ($answer) { true => 'ja', false => 'nein', null => '–' };
@endphp

<dl {{ $attributes->merge(['class' => 'grid grid-cols-[max-content_1fr] gap-x-6 gap-y-1']) }}>
    <dt class="font-semibold">Selbst getippt</dt>
    <dd>{{ $evaluation?->self_typing?->label() ?? '–' }}</dd>
    <dt class="font-semibold">Nachgefragt, wenn es hing</dt>
    <dd>{{ $evaluation?->asked_when_stuck?->label() ?? '–' }}</dd>
    <dt class="font-semibold">Ausprobiert, was nicht in der Aufgabe stand</dt>
    <dd>{{ $yesNo($evaluation?->tried_beyond_task) }}</dd>
    <dt class="font-semibold">KI-Nutzung festgestellt</dt>
    <dd>
        {{ $yesNo($evaluation?->ai_use_detected) }}{{ $evaluation?->ai_use_detected && $evaluation->ai_switched_to ? ', umgeschwenkt auf: '.$evaluation->ai_switched_to : '' }}
    </dd>
</dl>
