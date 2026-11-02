<x-layout title="Übersicht">
    <header class="flex items-center justify-between">
        <h1 class="mb-0">Übersicht</h1>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="mt-0">Abmelden</button>
        </form>
    </header>

    <p>Angemeldet als {{ auth()->user()->name }}.</p>

    @if (session('status'))
        <p class="bg-green-50 px-3 py-2 text-green-800">{{ session('status') }}</p>
    @endif

    <h2>Praktikanten</h2>

    <p><a href="{{ route('matrix') }}">Matrix: alle Praktikanten im Vergleich</a></p>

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
                            @elseif ($intern->evaluation->status === App\Enums\EvaluationStatus::Submitted)
                                zur Prüfung seit {{ $intern->evaluation->submitted_at?->format('d.m.Y') }}
                            @elseif ($intern->evaluation->status === App\Enums\EvaluationStatus::Approved)
                                freigegeben am {{ $intern->evaluation->final_review_date?->format('d.m.Y') }}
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
