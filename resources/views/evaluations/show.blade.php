<x-layout :title="'Bewertung: '.$intern->full_name">
    <p><a href="{{ route('dashboard') }}">← Zurück zur Übersicht</a></p>

    <h1>Bewertung: {{ $intern->full_name }}</h1>

    @if (session('status'))
        <p class="bg-green-50 px-3 py-2 text-green-800">{{ session('status') }}</p>
    @endif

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
