@props(['intern', 'compact' => false])

@if ($compact)
    <p class="muted">
        {{ $intern->full_name }} · {{ $intern->internshipType->name }} ·
        {{ $intern->start_date->format('d.m.Y') }} – {{ $intern->end_date->format('d.m.Y') }}
    </p>
@else
    <section class="card">
        <h2>Kopfdaten</h2>
        <dl class="facts">
            <dt>Praktikumsart</dt>
            <dd>{{ $intern->internshipType->name }}</dd>

            <dt>Zeitraum</dt>
            <dd>{{ $intern->start_date->format('d.m.Y') }} – {{ $intern->end_date->format('d.m.Y') }} ({{ $intern->internshipDuration->label }})</dd>

            <dt>Betreuer</dt>
            <dd>{{ $intern->mentor->name }}</dd>

            <dt>Aufgabe(n)</dt>
            <dd>{{ $intern->tasks ?: '–' }}</dd>

            <dt>Werkzeug</dt>
            <dd>{{ $intern->tool ?: '–' }}</dd>
        </dl>
    </section>
@endif
