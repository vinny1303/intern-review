<x-layout :title="'Belegkarte: '.$intern->full_name">
    <p><a href="{{ route('interns.evaluation.show', $intern) }}">← Zurück zur Bewertung</a></p>

    <h1>Belegkarte</h1>
    <x-intern-header :intern="$intern" compact />

    @if (session('status'))
        <p class="bg-green-50 px-3 py-2 text-green-800">{{ session('status') }}</p>
    @endif

    <p>
        In Woche 1 und 2 je Beobachtungstag eine Tageskarte, T1 bis T{{ $maxDailyCards }}. Je Kürzel ein Kreuz, wenn es an dem Tag vorkam.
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
                        {{-- nach Datum sortiert, die Zeilennummer ist die Nummer der Karte (O31) --}}
                        <td>T{{ $loop->iteration }}</td>
                        <td>{{ $dailyCard->observed_on->format('d.m.Y') }}</td>
                        @foreach (array_keys($countFields) as $field)
                            <td>{{ $dailyCard->$field ? '✔' : '–' }}</td>
                        @endforeach
                        <td>{{ $dailyCard->note }}</td>
                        <td class="whitespace-nowrap">
                            <a href="{{ route('interns.evaluation.daily-cards.edit', [$intern, $dailyCard]) }}">Bearbeiten</a>
                            <form method="POST" action="{{ route('interns.evaluation.daily-cards.destroy', [$intern, $dailyCard]) }}" class="ml-3 inline"
                                  onsubmit="return confirm('Tageskarte T{{ $loop->iteration }} wirklich löschen?')">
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
                    <td>{{ $weeklyCards->isEmpty() ? 'Summe' : 'Summe mit Wochenkarten' }}</td>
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

    @if ($dailyCards->count() >= $maxDailyCards)
        <p class="text-gray-500">Alle {{ $maxDailyCards }} Tageskarten sind angelegt.</p>
    @elseif ($intern->start_date->isAfter(today()))
        {{-- Tageskarten gibt es nur für heute und frühere Tage im Praktikum (O37) --}}
        <p class="text-gray-500">Tageskarten gibt es ab dem {{ $intern->start_date->format('d.m.Y') }}, dem ersten Tag des Praktikums.</p>
    @else
        <p><a href="{{ route('interns.evaluation.daily-cards.create', $intern) }}">+ Tageskarte</a></p>
    @endif

    {{-- Ab Woche 3 je Woche eine Karte, nur bei Praktika ab 3 Wochen (09, S. 3; O18) --}}
    @if ($weeklyCardWeeks !== [])
        <h2>Wochenkarten</h2>
        <p class="text-gray-500">
            Ab Woche 3 eine Karte je Woche, im Wochengespräch am Freitag. Je Kürzel, an wie vielen Tagen der Woche es vorkam.
            Eine Wochenkarte zählt als 5 Beobachtungstage (O16).
        </p>

        @if ($weeklyCards->isEmpty())
            <p>Noch keine Wochenkarte.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Woche</th>
                        @foreach ($countFields as ['code' => $code, 'meaning' => $meaning])
                            <th title="{{ $meaning }}">{{ $code }}</th>
                        @endforeach
                        @if ($intern->internshipType->has_review_findings)
                            <th>Tickets</th>
                            @foreach ($reviewFields as ['code' => $code, 'meaning' => $meaning])
                                <th title="{{ $meaning }}">{{ $code }}</th>
                            @endforeach
                        @endif
                        <th>Was aufgefallen ist</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($weeklyCards as $weeklyCard)
                        <tr>
                            <td>W{{ $weeklyCard->week }}</td>
                            @foreach (array_keys($countFields) as $field)
                                <td>{{ $weeklyCard->$field }}</td>
                            @endforeach
                            @if ($intern->internshipType->has_review_findings)
                                <td>{{ $weeklyCard->closed_tickets_count ?? '–' }}</td>
                                @foreach (array_keys($reviewFields) as $field)
                                    <td>{{ $weeklyCard->$field ?? '–' }}</td>
                                @endforeach
                            @endif
                            <td>{{ $weeklyCard->note }}</td>
                            <td class="whitespace-nowrap">
                                <a href="{{ route('interns.evaluation.weekly-cards.edit', [$intern, $weeklyCard]) }}">Bearbeiten</a>
                                <form method="POST" action="{{ route('interns.evaluation.weekly-cards.destroy', [$intern, $weeklyCard]) }}" class="ml-3 inline"
                                      onsubmit="return confirm('Wochenkarte W{{ $weeklyCard->week }} wirklich löschen?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="mt-0 bg-transparent p-0 text-red-700 underline hover:bg-transparent hover:text-red-900">Löschen</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($intern->internshipType->has_review_findings)
                <p class="text-gray-500">
                    Gelesen wird die Bewegung, nicht die Summe (09): Gehen F und T zurück, hat er gelernt.
                    Tritt W mehrfach auf, arbeitet er Reviews ab, ohne sie zu verstehen.
                </p>
            @endif
        @endif

        @if ($nextFreeWeek === null)
            <p class="text-gray-500">Für alle Wochen gibt es eine Wochenkarte.</p>
        @elseif ($intern->weekStartsOn($nextFreeWeek)->isAfter(today()))
            <p class="text-gray-500">Die nächste Wochenkarte, W{{ $nextFreeWeek }}, gibt es ab {{ $intern->weekStartsOn($nextFreeWeek)->format('d.m.Y') }}.</p>
        @else
            <p><a href="{{ route('interns.evaluation.weekly-cards.create', $intern) }}">+ Wochenkarte</a></p>
        @endif
    @endif

    <h2>Auszählung</h2>
    <dl class="grid grid-cols-[max-content_1fr] gap-x-6 gap-y-1.5">
        <x-observation-summary :intern="$intern" :result="$result" />
    </dl>
    <ul class="mt-3 list-disc pl-5 text-gray-500">
        <li>
            Die Summe eines Kürzels ist die Zahl der Tage, an denen es vorkam: die Kreuze der Tageskarten
            (O15){{ $weeklyCardWeeks !== [] ? ' und die Tage auf den Wochenkarten' : '' }}.
        </li>
        {{-- Ohne Noten gibt es kein TE und keine Note, für die die Zahlen eine Hilfe wären (Kurzbogen, 08 S. 6 f.) --}}
        @if ($intern->internshipType->is_graded)
            <li>
                TE-Anteil = Tage mit TE ÷ Beobachtungstage. Über der Hälfte der Tage spricht für eine 4 im Testverhalten.
            </li>
            <li>
                AN je Tag = Tage mit AN ÷ Beobachtungstage. Für den Mentoring-Aufwand: kein AN = 4, unter 0,3 = 3, fast täglich = 2, ständig = 1.
            </li>
            <li>Beides sind Orientierungshilfen. Die Note setzt der Betreuer auf der Seite Einzelnoten.</li>
        @else
            <li>AN je Tag = Tage mit AN ÷ Beobachtungstage.</li>
        @endif
    </ul>
</x-layout>
