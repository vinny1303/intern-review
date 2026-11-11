<x-layout :title="'Einzelnoten: '.$intern->full_name">
    <p><a href="{{ route('interns.evaluation.show', $intern) }}">← Zurück zur Bewertung</a></p>

    <h1>Einzelnoten</h1>
    <x-intern-header :intern="$intern" compact />

    <p class="text-gray-500">
        4 deutlich über Erwartung · 3 erfüllt · 2 teilweise · 1 nicht erfüllt ·
        n.b. nicht beobachtet (zählt nicht in den Schnitt)
    </p>

    {{-- Unter 4 Beobachtungstagen zählen die Noten aus der Belegkarte als n.b. (O20) --}}
    @unless ($result->isObservationCountReliable())
        <p class="bg-yellow-50 px-3 py-2 text-yellow-900">
            @if ($intern->internshipType->min_weekly_cards !== null)
                Auszählung nicht belastbar: erst {{ $intern->evaluation?->weeklyCards->count() ?? 0 }} von mindestens
                {{ $intern->internshipType->min_weekly_cards }} Wochenkarten.
            @else
                Auszählung nicht belastbar: erst {{ $result->observationDays() }} von mindestens
                {{ App\Services\EvaluationResult::MIN_OBSERVATION_DAYS }} Beobachtungstagen.
            @endif
            Die Noten bei den markierten Kriterien zählen bis dahin als n.b.
        </p>
    @endunless

    {{-- Beim Praxissemester die Reviewbefunde je Woche als Hilfe beim Benoten, gerechnet wird damit nichts (09, S. 3; 10, S. 8) --}}
    @if ($intern->internshipType->has_review_findings && $intern->evaluation?->weeklyCards->isNotEmpty())
        <x-review-findings-by-week :weekly-cards="$intern->evaluation->weeklyCards" />
    @endif

    @foreach ($errors->all() as $message)
        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
    @endforeach

    <form method="POST" action="{{ route('interns.evaluation.scores.update', $intern) }}">
        @csrf
        @method('PUT')

        @foreach ($areas as $area)
            <h2>{{ $area->label() }}</h2>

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
                    @foreach ($criteriaByArea->get($area->value, []) as $criterion)
                        @php($score = $scoresByCriterion->get($criterion->id))
                        <tr>
                            <td>
                                {{ $criterion->name }}
                                @if ($criterion->based_on_observations && ! $result->isObservationCountReliable())
                                    <span class="text-sm text-yellow-800">zählt als n.b.</span>
                                @endif
                                {{-- Die Zahl aus der Belegkarte, wie die Spalte „Quelle“ in der Maske (08). Ohne n.b.-Regel nur als Stütze (O21) --}}
                                @if ($criterion->observation_field)
                                    <span class="block text-sm text-gray-500">
                                        {{ App\Models\DailyCard::COUNT_FIELDS[$criterion->observation_field]['code'] }}
                                        @if ($result->observationDays() === 0)
                                            noch keine Tageskarte
                                        @else
                                            an {{ $result->observationSum($criterion->observation_field) }} von {{ $result->observationDays() }} Tagen
                                        @endif
                                        @unless ($criterion->based_on_observations)
                                            (stützend)
                                        @endunless
                                    </span>
                                @endif
                            </td>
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
