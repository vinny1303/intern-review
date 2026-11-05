@props(['intern', 'result', 'withOutcome' => false])

{{--
    Die Auswertung eines Bogens als Liste: Schnitte, Zähler, Prüfblick, Belegkarte.
    Mit with-outcome zusätzlich Belastbar? und Schwelle: auf der Seite Entscheidung immer,
    auf der Übersicht erst, wenn das Ergebnis endgültig ist (EvaluationResult::isFinal).
--}}
<dl class="grid grid-cols-[max-content_1fr] gap-x-6 gap-y-1.5">
    @foreach (App\Enums\CriterionArea::cases() as $area)
        <dt class="font-semibold">Schnitt {{ $area->label() }}</dt>
        <dd><x-average :value="$result->average($area)" /></dd>
    @endforeach

    <dt class="font-semibold">n.b. gesamt</dt>
    <dd>{{ $result->notObservedCount() }}</dd>

    <dt class="font-semibold">Noten 1</dt>
    <dd>{{ $result->gradeOneCount() }}</dd>

    <dt class="font-semibold">Noten 4 im Fachlichen</dt>
    <dd>{{ $result->technicalGradeFourCount() }}</dd>

    @if ($intern->internshipType->has_calibration)
        <dt class="font-semibold">Prüfblick</dt>
        <dd>
            @if ($result->calibrationGradeIsOverridden())
                {{ $result->calibrationOverrideLabel() }}
                <span class="text-gray-500">(von Hand gesetzt, berechnet wäre {{ $result->calibrationGrade() ?? '–' }})</span>
            @else
                {{ $result->calibrationGrade() ?? '–' }}
                <span class="text-gray-500">(berechnet aus dem Eichteil, zählt im Schnitt fachlich mit)</span>
            @endif
        </dd>
    @endif

    <x-observation-summary :intern="$intern" :result="$result" />

    @if ($withOutcome)
        <dt class="font-semibold">Belastbar?</dt>
        <dd><x-reliability :value="$result->reliability()" /></dd>

        <dt class="font-semibold">Schwelle</dt>
        <dd>
            <x-threshold :value="$result->threshold()" />
            @if ($intern->internshipType->threshold_rule)
                <span class="text-gray-500">({{ $intern->internshipType->threshold_rule->label() }})</span>
            @endif
        </dd>
    @endif
</dl>
