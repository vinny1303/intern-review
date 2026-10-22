<x-layout :title="'Bewertung: '.$intern->full_name">
    <p><a href="{{ route('dashboard') }}">← Zurück zur Übersicht</a></p>

    <h1>Bewertung: {{ $intern->full_name }}</h1>

    <x-intern-header :intern="$intern" />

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
