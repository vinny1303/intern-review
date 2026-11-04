<x-layout title="Matrix" wide>
    <p><a href="{{ route('dashboard') }}">← Zurück zur Übersicht</a></p>

    <h1>Matrix</h1>
    <p class="text-gray-500">
        Alle Praktikanten im Vergleich. Die Werte rechnen sich bei jedem Aufruf aus den Bögen.
    </p>

    @if ($interns->isEmpty())
        <p>Keine Praktikanten vorhanden.</p>
    @else
        <table class="text-sm">
            <thead>
                <tr>
                    <th>Nr</th>
                    <th>Name</th>
                    <th>von</th>
                    <th>bis</th>
                    <th>Zielgruppe</th>
                    <th>Dauer</th>
                    @foreach (App\Enums\CriterionArea::cases() as $area)
                        <th>{{ $area->label() }}</th>
                    @endforeach
                    <th>Schwelle</th>
                    <th>Empfehlung</th>
                    <th>Belastbar?</th>
                    @if ($showMentorColumn)
                        <th>Betreuer</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($interns as $intern)
                    @php($result = $intern->evaluationResult())
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><a href="{{ route('interns.evaluation.show', $intern) }}">{{ $intern->full_name }}</a></td>
                        <td>{{ $intern->start_date->format('d.m.Y') }}</td>
                        <td>{{ $intern->end_date->format('d.m.Y') }}</td>
                        <td>{{ $intern->internshipType->name }}</td>
                        <td>{{ $intern->internshipDuration->label }}</td>
                        @foreach (App\Enums\CriterionArea::cases() as $area)
                            <td><x-average :value="$result->average($area)" /></td>
                        @endforeach
                        <td><x-threshold :value="$result->isFinal() ? $result->threshold()
                            : null" /></td>
                        {{-- Ohne Noten gibt es keine Empfehlung (O39), grau wie „entfällt“ bei der Schwelle --}}
                        <td>
                            @if ($intern->internshipType->is_graded)
                                <x-recommendation :value="$intern->evaluation?->recommendation" />
                            @else
                                <span class="text-gray-500">entfällt</span>
                            @endif
                        </td>
                        <td><x-reliability :value="$result->isFinal() ? $result->reliability()
                            : null" /></td>
                        @if ($showMentorColumn)
                            <td>{{ $intern->mentor->name }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-layout>
