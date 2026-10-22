<x-layout title="Praktikant anlegen">
    <h1>Praktikant anlegen</h1>

    <form method="POST" action="{{ route('interns.store') }}">
        @csrf

        <label for="name">Name</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="255">
        @error('name')
            <p class="error">{{ $message }}</p>
        @enderror

        <label for="start_date">von</label>
        <input id="start_date" type="date" name="start_date" value="{{ old('start_date') }}" required>
        @error('start_date')
            <p class="error">{{ $message }}</p>
        @enderror

        <label for="end_date">bis</label>
        <input id="end_date" type="date" name="end_date" value="{{ old('end_date') }}" required>
        @error('end_date')
            <p class="error">{{ $message }}</p>
        @enderror

        <label for="duration_weeks">Dauer</label>
        <select id="duration_weeks" name="duration_weeks" required>
            <option value="">Bitte wählen</option>
            @foreach ($durations as $weeks)
                <option value="{{ $weeks }}" @selected(old('duration_weeks') == $weeks)>
                    {{ $weeks }} {{ $weeks === 1 ? 'Woche' : 'Wochen' }}
                </option>
            @endforeach
        </select>
        @error('duration_weeks')
            <p class="error">{{ $message }}</p>
        @enderror

        <label for="internship_type_id">Praktikumsart</label>
        <select id="internship_type_id" name="internship_type_id" required>
            <option value="">Bitte wählen</option>
            @foreach ($internshipTypes as $internshipType)
                <option value="{{ $internshipType->id }}" @selected(old('internship_type_id') == $internshipType->id)>
                    {{ $internshipType->name }}
                </option>
            @endforeach
        </select>
        @error('internship_type_id')
            <p class="error">{{ $message }}</p>
        @enderror

        <label for="mentor_id">Betreuer</label>
        @if ($mentors->isEmpty())
            <p class="error">In deiner Abteilung gibt es noch keine Betreuer.</p>
        @endif
        <select id="mentor_id" name="mentor_id" required>
            <option value="">Bitte wählen</option>
            @foreach ($mentors as $mentor)
                <option value="{{ $mentor->id }}" @selected(old('mentor_id') == $mentor->id)>
                    {{ $mentor->name }}
                </option>
            @endforeach
        </select>
        @error('mentor_id')
            <p class="error">{{ $message }}</p>
        @enderror

        <label for="tasks">Aufgabe(n)</label>
        <textarea id="tasks" name="tasks" rows="3">{{ old('tasks') }}</textarea>
        @error('tasks')
            <p class="error">{{ $message }}</p>
        @enderror

        <label for="tool">Werkzeug</label>
        <input id="tool" type="text" name="tool" value="{{ old('tool') }}" maxlength="255">
        @error('tool')
            <p class="error">{{ $message }}</p>
        @enderror

        <button type="submit">Speichern</button>
    </form>

    <p><a href="{{ route('dashboard') }}">Zurück zur Übersicht</a></p>
</x-layout>
