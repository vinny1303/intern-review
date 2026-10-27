<x-layout :title="'Bewertung: '.$intern->full_name">
    <p><a href="{{ route('dashboard') }}">← Zurück zur Übersicht</a></p>

    <h1>Bewertung: {{ $intern->full_name }}</h1>

    @if (session('status'))
        <p class="bg-green-50 px-3 py-2 text-green-800">{{ session('status') }}</p>
    @endif

    <x-intern-header :intern="$intern" />

    <section class="mb-6 border border-gray-200 px-4 pb-2">
        <h2 class="mt-4">Auswertung</h2>
        <p class="text-gray-500">Rechnet sich aus den Einzelnoten und der Belegkarte. n.b. zählt nicht in den Schnitt.</p>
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

            <x-observation-summary :result="$result" />
        </dl>
        <p class="text-gray-500">Belastbar?, Schwelle und Vorschlag folgen.</p>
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
