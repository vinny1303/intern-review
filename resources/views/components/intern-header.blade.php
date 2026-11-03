@props(['intern', 'compact' => false])

@if ($compact)
    <p class="text-gray-500">
        {{ $intern->full_name }} · {{ $intern->internshipType->name }} ·
        {{ $intern->start_date->format('d.m.Y') }} – {{ $intern->end_date->format('d.m.Y') }}
    </p>
@else
    <section class="mb-6 border border-gray-200 px-4 pb-2">
        <h2 class="mt-4">
            Kopfdaten
            {{-- Nur der Leiter, solange die Bewertung in Arbeit ist (InternPolicy::update) --}}
            @can('update', $intern)
                <a href="{{ route('interns.edit', $intern) }}" class="ml-2 text-base font-normal">Bearbeiten</a>
            @endcan
        </h2>
        <dl class="grid grid-cols-[max-content_1fr] gap-x-6 gap-y-1.5">
            <dt class="font-semibold">Praktikumsart</dt>
            <dd>{{ $intern->internshipType->name }}</dd>

            <dt class="font-semibold">Zeitraum</dt>
            <dd>{{ $intern->start_date->format('d.m.Y') }} – {{ $intern->end_date->format('d.m.Y') }} ({{ $intern->internshipDuration->label }})</dd>

            <dt class="font-semibold">Betreuer</dt>
            <dd>{{ $intern->mentor->name }}</dd>

            <dt class="font-semibold">Aufgabe(n)</dt>
            <dd>{{ $intern->tasks ?: '–' }}</dd>

            <dt class="font-semibold">Werkzeug</dt>
            <dd>{{ $intern->tool ?: '–' }}</dd>
        </dl>
    </section>
@endif
