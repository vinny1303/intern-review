@props(['weeklyCards'])

{{-- Reviewbefunde je Woche auf der Seite Einzelnoten, nur beim Praxissemester (09, S. 3). Nur die Befunde mit passendem Kriterium.
     „Gelesen wird die Bewegung, nicht die Summe“, deshalb je Woche und nicht als Summe. ? heißt: in dieser Woche nicht eingetragen. --}}
<div class="mt-4 text-sm text-gray-500">
    <p class="font-semibold text-gray-700">Reviewbefunde je Woche</p>
    <div class="grid grid-cols-[max-content_max-content_1fr] gap-x-4">
        @foreach (App\Models\WeeklyCard::REVIEW_FIELDS as $field => ['code' => $code, 'criteria' => $criteria])
            @continue($criteria === null)
            <span class="font-semibold text-gray-700">{{ $code }}</span>
            <span>{{ $weeklyCards->map(fn (App\Models\WeeklyCard $card): string => 'W'.$card->week.': '.($card->$field ?? '?'))->join(' – ') }}</span>
            <span>→ {{ $criteria }}</span>
        @endforeach
    </div>
</div>
