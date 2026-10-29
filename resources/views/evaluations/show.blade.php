<x-layout :title="'Bewertung: '.$intern->full_name">
    <p><a href="{{ route('dashboard') }}">← Zurück zur Übersicht</a></p>

    <h1>Bewertung: {{ $intern->full_name }}</h1>
    <p><span class="font-semibold">Stand:</span> {{ $workflowStatus }}</p>

    @if (session('status'))
        <p class="bg-green-50 px-3 py-2 text-green-800">{{ session('status') }}</p>
    @endif

    <x-intern-header :intern="$intern" />

    <section class="mb-6 border border-gray-200 px-4 pb-2">
        <h2 class="mt-4">Auswertung</h2>
        <p class="text-gray-500">Rechnet sich aus den Einzelnoten und der Belegkarte. n.b. zählt nicht in den Schnitt.</p>
        <x-evaluation-summary :intern="$intern" :result="$result" />
        <p class="text-gray-500">Belastbar?, Schwelle und den Vorschlag zeigt die Seite Entscheidung.</p>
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
