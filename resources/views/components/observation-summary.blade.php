@props(['intern', 'result'])

@php
    $selfTestedShare = $result->selfTestedShare();
    $neededPushPerDay = $result->neededPushPerDay();
    // Beim Praxissemester entscheiden die Wochenkarten, sonst die Beobachtungstage (O20)
    $minWeeklyCards = $intern->internshipType->min_weekly_cards;
    $requirement = $minWeeklyCards !== null
        ? $minWeeklyCards.' Wochenkarten'
        : App\Services\EvaluationResult::MIN_OBSERVATION_DAYS.' Beobachtungstage';
@endphp

{{-- Auszählung der Belegkarte als Zeilen einer <dl>. Leer (keine Beobachtungstage) zeigt einen Strich. --}}
<dt class="font-semibold">Beobachtungstage</dt>
<dd>
    {{ $result->observationDays() }}
    {{-- Bis dahin zählen die Noten aus der Belegkarte als n.b. (O20) --}}
    {{-- ohne Noten gibt es nichts, was n.b werden könnte --}}
    @if ($intern->internshipType->is_graded && (! $result->isObservationCountReliable()))
        <span class="ml-2 bg-yellow-50 px-1.5 py-0.5 text-yellow-900">
            Auszählung nicht belastbar, mindestens {{ $requirement }} nötig
        </span>
    @endif
</dd>

@if (array_key_exists("self_tested_count", $intern->internshipType->observationFields()))
<dt class="font-semibold">TE-Anteil</dt>
<dd>
    @if ($selfTestedShare === null)
        <span class="text-gray-400">–</span>
    @else
        {{ number_format($selfTestedShare * 100, 0, ',', '.') }} %
    @endif
</dd>
@endif

<dt class="font-semibold">AN je Tag</dt>
<dd>
    @if ($neededPushPerDay === null)
        <span class="text-gray-400">–</span>
    @else
        {{ number_format($neededPushPerDay, 2, ',', '.') }}
    @endif
</dd>
