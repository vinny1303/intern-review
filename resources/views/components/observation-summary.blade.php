@props(['result'])

@php
    $selfTestedShare = $result->selfTestedShare();
    $neededPushPerDay = $result->neededPushPerDay();
@endphp

{{-- Auszählung der Belegkarte als Zeilen einer <dl>. Leer (keine Beobachtungstage) zeigt einen Strich. --}}
<dt class="font-semibold">Beobachtungstage</dt>
<dd>{{ $result->observationDays() }}</dd>

<dt class="font-semibold">TE-Anteil</dt>
<dd>
    @if ($selfTestedShare === null)
        <span class="text-gray-400">–</span>
    @else
        {{ number_format($selfTestedShare * 100, 0, ',', '.') }} %
    @endif
</dd>

<dt class="font-semibold">AN je Tag</dt>
<dd>
    @if ($neededPushPerDay === null)
        <span class="text-gray-400">–</span>
    @else
        {{ number_format($neededPushPerDay, 2, ',', '.') }}
    @endif
</dd>
