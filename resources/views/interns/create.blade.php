<x-layout title="Praktikant anlegen">
    <h1>Praktikant anlegen</h1>

    <form method="POST" action="{{ route('interns.store') }}">
        @csrf

        <label for="first_name">Vorname</label>
        <input id="first_name" type="text" name="first_name" value="{{ old('first_name') }}" required maxlength="255">
        @error('first_name')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <label for="last_name">Nachname</label>
        <input id="last_name" type="text" name="last_name" value="{{ old('last_name') }}" required maxlength="255">
        @error('last_name')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <label for="internship_type_id">Praktikumsart</label>
        <select id="internship_type_id" name="internship_type_id" required>
            <option value="">Bitte wählen</option>
            @foreach ($internshipTypes as $internshipType)
                <option value="{{ $internshipType->id }}" data-requires-end-date="{{ $internshipType->requires_end_date ? '1' : '0' }}" @selected(old('internship_type_id') == $internshipType->id)>
                    {{ $internshipType->name }}
                </option>
            @endforeach
        </select>
        @error('internship_type_id')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <label for="start_date">von</label>
        <input id="start_date" type="date" name="start_date" value="{{ old('start_date') }}" required>
        @error('start_date')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <label for="internship_duration_id">Dauer</label>
        <select id="internship_duration_id" name="internship_duration_id" required>
            <option value="">Bitte wählen</option>
            @foreach ($internshipDurations as $internshipDuration)
                <option value="{{ $internshipDuration->id }}" @selected(old('internship_duration_id') == $internshipDuration->id)>
                    {{ $internshipDuration->label }}
                </option>
            @endforeach
        </select>
        @error('internship_duration_id')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <div id="end_date_field">
            <label for="end_date">bis</label>
            <input id="end_date" type="date" name="end_date" value="{{ old('end_date') }}">
            <p class="text-gray-500">Nur beim Praxissemester. Frühestens am letzten Tag der Dauer. Sonst wird „bis“ aus von + Dauer berechnet.</p>
            @error('end_date')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <label for="mentor_id">Betreuer</label>
        @if ($mentors->isEmpty())
            <p class="mt-1 text-sm text-red-700">In deiner Abteilung gibt es noch keine Betreuer.</p>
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
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <label for="tasks">Aufgabe(n)</label>
        <textarea id="tasks" name="tasks" rows="3">{{ old('tasks') }}</textarea>
        @error('tasks')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <label for="tool">Werkzeug</label>
        <input id="tool" type="text" name="tool" value="{{ old('tool') }}" maxlength="255">
        @error('tool')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <button type="submit">Speichern</button>
    </form>

    <p><a href="{{ route('dashboard') }}">Zurück zur Übersicht</a></p>

    <script>
        // Zeigt "bis" nur bei Zielgruppen, bei denen es eingetragen wird (Praxissemester).
        // Ein ausgeblendetes Feld wird deaktiviert und deshalb nicht mitgeschickt.
        const internshipType = document.getElementById('internship_type_id');
        const endDateField = document.getElementById('end_date_field');
        const endDate = document.getElementById('end_date');

        function toggleEndDate() {
            const requiresEndDate = internshipType.selectedOptions[0]?.dataset.requiresEndDate === '1';

            endDateField.hidden = ! requiresEndDate;
            endDate.disabled = ! requiresEndDate;
            endDate.required = requiresEndDate;
        }

        internshipType.addEventListener('change', toggleEndDate);
        toggleEndDate();
    </script>
</x-layout>
