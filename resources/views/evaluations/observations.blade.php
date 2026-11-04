<x-layout :title="'Belegkarte: '.$intern->full_name">
    <p><a href="{{ route('interns.evaluation.show', $intern) }}">← Zurück zur Bewertung</a></p>

    <h1>Belegkarte</h1>
    <x-intern-header :intern="$intern" compact />

    @if (session('status'))
        <p class="bg-green-50 px-3 py-2 text-green-800">{{ session('status') }}</p>
    @endif

    <p>
        Je Beobachtungstag eine Tageskarte, T1 bis T{{ $maxDailyCards }}. Je Kürzel die Anzahl Striche, Mehrfachnennung erlaubt. TE wird je Tag nur angekreuzt.
        Beobachtungstage und Summen rechnet die Anwendung aus.
    </p>

    <p class="text-gray-500">
        {{ collect($countFields)->map(fn (array $countField): string => $countField['code'].' '.$countField['meaning'])->implode(' · ') }}
    </p>

    <h2>Tageskarten</h2>

    @if ($dailyCards->isEmpty())
        <p>Noch keine Tageskarte.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Tag</th>
                    <th>Datum</th>
                    @foreach ($countFields as ['code' => $code, 'meaning' => $meaning])
                        <th title="{{ $meaning }}">{{ $code }}</th>
                    @endforeach
                    <th>Was ist aufgefallen?</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($dailyCards as $dailyCard)
                    <tr>
                        <td>T{{ $dailyCard->day_number }}</td>
                        <td>{{ $dailyCard->observed_on->format('d.m.Y') }}</td>
                        @foreach ($countFields as $field => ['max' => $max])
                            <td>{{ $max === 1 ? ($dailyCard->$field ? '✔' : '–') : $dailyCard->$field }}</td>
                        @endforeach
                        <td>{{ $dailyCard->note }}</td>
                        <td class="whitespace-nowrap">
                            <a href="{{ route('interns.evaluation.daily-cards.edit', [$intern, $dailyCard]) }}">Bearbeiten</a>
                            <form method="POST" action="{{ route('interns.evaluation.daily-cards.destroy', [$intern, $dailyCard]) }}" class="ml-3 inline"
                                  onsubmit="return confirm('Tageskarte T{{ $dailyCard->day_number }} wirklich löschen?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="mt-0 bg-transparent p-0 text-red-700 underline hover:bg-transparent hover:text-red-900">Löschen</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="font-semibold">
                    <td>Summe</td>
                    <td></td>
                    @foreach (array_keys($countFields) as $field)
                        <td>{{ $result->observationSum($field) }}</td>
                    @endforeach
                    <td></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    @endif

    @if ($dailyCards->count() < $maxDailyCards)
        <p><a href="{{ route('interns.evaluation.daily-cards.create', $intern) }}">+ Tageskarte</a></p>
    @else
        <p class="text-gray-500">Alle {{ $maxDailyCards }} Tageskarten sind angelegt.</p>
    @endif

    <h2>Auszählung</h2>
    <dl class="grid grid-cols-[max-content_1fr] gap-x-6 gap-y-1.5">
        <x-observation-summary :result="$result" />
    </dl>
    <ul class="mt-3 list-disc pl-5 text-gray-500">
        <li>
            TE-Anteil = Tage mit TE ÷ Beobachtungstage. TE wird je Tag nur angekreuzt, die Summe ist also die Zahl der Tage mit TE (O15).
            Über der Hälfte der Tage spricht für eine 4 im Testverhalten.
        </li>
        <li>
            AN je Tag = Summe AN ÷ Beobachtungstage. Für den Mentoring-Aufwand: kein AN = 4, unter 0,3 = 3, fast täglich = 2, ständig = 1.
        </li>
        <li>Beides sind Orientierungshilfen. Die Note setzt der Betreuer auf der Seite Einzelnoten.</li>
    </ul>
</x-layout>
