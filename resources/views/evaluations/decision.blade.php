    @if ($intern->internshipType->is_graded)
        <section class="mb-6 border border-gray-200 px-4 pb-2">
            <h2 class="mt-4">Was das System ausrechnet</h2>
            {{-- … alles wie bei dir, bis zu „Der Vorschlag ist keine Entscheidung …“ --}}
        </section>
    @else
        <p class="mb-6 text-gray-500">Diese Zielgruppe hat keine Noten. Schwelle, Belastbar? und Vorschlag entfallen, eine Empfehlung gibt es nicht.</p>
    @endif

    <h2>Deine Entscheidung</h2>

    <form id="decision" method="POST" action="{{ route('interns.evaluation.decision.update', $intern) }}">
        @csrf
        @method('PUT')

        @if ($intern->internshipType->is_graded)
            <label for="recommendation">Empfehlung</label>
            {{-- … <select>, @error und der Hinweis zu „offen“ wie bei dir --}}
        @else
            <p><span class="font-semibold">Empfehlung:</span> entfällt für diese Zielgruppe</p>
        @endif

        <label for="justification">{{ $intern->internshipType->is_graded ? 'Begründung' : 'Beobachtung' }}</label>
        <textarea id="justification" name="justification" rows="3">{{ old('justification', $evaluation?->justification) }}</textarea>
        @error('justification')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
        @if ($intern->internshipType->is_graded)
            <p class="text-gray-500">
                Pflicht, sobald eine Empfehlung gewählt ist, auch wenn sie dem Vorschlag folgt.
                Zwei Sätze: einer zur Substanz, einer zum Verhalten.
            </p>
        @else
            <p class="text-gray-500">Zum Abschließen Pflicht. Drei Sätze: Interesse, Auffassungsvermögen, Auffälligkeiten.</p>
        @endif

        {{-- Buttons und Hinweis zum Abschließen wie bisher, für alle Zielgruppen --}}
    </form>
</x-layout>