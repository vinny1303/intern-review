<x-layout title="Übersicht">
    <header>
        <h1>Übersicht</h1>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Abmelden</button>
        </form>
    </header>

    <p>Angemeldet als {{ auth()->user()->name }}.</p>

    @if (session('status'))
        <p class="status">{{ session('status') }}</p>
    @endif

    <h2>Praktikanten</h2>

    @can('create', App\Models\Intern::class)
        <p><a href="{{ route('interns.create') }}">Praktikant anlegen</a></p>
    @endcan

    @if ($interns->isEmpty())
        <p>Keine Praktikanten vorhanden.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Zeitraum</th>
                    <th>Praktikumsart</th>
                    @if ($showMentorColumn)
                        <th>Betreuer</th>
                    @endif
                    <th>Bewertung</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($interns as $intern)
                    <tr>
                        <td><a href="{{ route('interns.evaluation.show', $intern) }}">{{ $intern->full_name }}</a></td>
                        <td>
                            {{ $intern->start_date->format('d.m.Y') }} – {{ $intern->end_date->format('d.m.Y') }}
                            ({{ $intern->internshipDuration->label }})
                        </td>
                        <td>{{ $intern->internshipType->name }}</td>
                        @if ($showMentorColumn)
                            <td>{{ $intern->mentor->name }}</td>
                        @endif
                        <td>
                            @if (! $intern->evaluation)
                                noch nicht begonnen
                            @elseif ($intern->evaluation->final_review_date)
                                abgeschlossen am {{ $intern->evaluation->final_review_date->format('d.m.Y') }}
                            @else
                                in Arbeit
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-layout>
