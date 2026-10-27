<x-layout :title="'Einzelnoten: '.$intern->full_name">
    <p><a href="{{ route('interns.evaluation.show', $intern) }}">← Zurück zur Bewertung</a></p>

    <h1>Einzelnoten</h1>
    <x-intern-header :intern="$intern" compact />

    <p class="text-gray-500">
        4 deutlich über Erwartung · 3 erfüllt · 2 teilweise · 1 nicht erfüllt ·
        n.b. nicht beobachtet (zählt nicht in den Schnitt)
    </p>

    @foreach ($errors->all() as $message)
        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
    @endforeach

    <form method="POST" action="{{ route('interns.evaluation.scores.update', $intern) }}">
        @csrf
        @method('PUT')

        @foreach ($areas as $area)
            <h2>{{ $area->label() }}</h2>

            @if ($area === App\Enums\CriterionArea::Technical)
                @if ($calibrationCriterion)
                    <p class="text-gray-500">
                        Der Prüfblick (grau hinterlegt) rechnet sich aus dem Eichteil: Treffer + 1. Lass ihn auf „offen“, dann gilt der berechnete Wert.
                        Eine Note in dieser Zeile überschreibt ihn von Hand.
                    </p>
                @else
                    <p class="text-gray-500">Für diese Zielgruppe gibt es keinen Eichteil, der Prüfblick bleibt leer.</p>
                @endif
            @endif

            <table class="table-fixed">
                <thead>
                    <tr>
                        <th class="w-2/5">Kriterium</th>
                        <th>offen</th>
                        <th>1</th>
                        <th>2</th>
                        <th>3</th>
                        <th>4</th>
                        <th>n.b.</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($area === App\Enums\CriterionArea::Technical && $calibrationCriterion)
                        @php($override = $scoresByCriterion->get($calibrationCriterion->id))
                        <tr class="bg-gray-50">
                            <td>
                                {{ $calibrationCriterion->name }}
                                <span class="text-sm text-gray-500">(berechnet: {{ $calculatedCalibrationGrade ?? '–' }})</span>
                            </td>
                            <td><input type="radio" name="scores[{{ $calibrationCriterion->id }}]" value="" aria-label="{{ $calibrationCriterion->name }}: berechnet" @checked($override === null)></td>
                            @foreach ([1, 2, 3, 4] as $grade)
                                <td><input type="radio" name="scores[{{ $calibrationCriterion->id }}]" value="{{ $grade }}" aria-label="{{ $calibrationCriterion->name }}: {{ $grade }}" @checked($override?->grade === $grade)></td>
                            @endforeach
                            <td><input type="radio" name="scores[{{ $calibrationCriterion->id }}]" value="nb" aria-label="{{ $calibrationCriterion->name }}: n.b." @checked($override?->not_observed === true)></td>
                        </tr>
                    @endif
                    @foreach ($criteriaByArea->get($area->value, []) as $criterion)
                        @php($score = $scoresByCriterion->get($criterion->id))
                        <tr>
                            <td>{{ $criterion->name }}</td>
                            <td><input type="radio" name="scores[{{ $criterion->id }}]" value="" aria-label="{{ $criterion->name }}: offen" @checked($score === null)></td>
                            @foreach ([1, 2, 3, 4] as $grade)
                                <td><input type="radio" name="scores[{{ $criterion->id }}]" value="{{ $grade }}" aria-label="{{ $criterion->name }}: {{ $grade }}" @checked($score?->grade === $grade)></td>
                            @endforeach
                            <td><input type="radio" name="scores[{{ $criterion->id }}]" value="nb" aria-label="{{ $criterion->name }}: n.b." @checked($score?->not_observed === true)></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach

        <button type="submit">Speichern</button>
    </form>
</x-layout>
