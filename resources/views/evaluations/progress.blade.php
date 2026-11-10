{{-- Abschnitt Etappen (Kurzbogen, 08 S. 6 f.; O41, O42). Erwartet $milestones (die Etappen der Zielgruppe, nach S1, S2, …)
     und $reachedOn (Etappe-id => Tag im Format Y-m-d, nur die erreichten). --}}
<x-layout :title="'Etappen: '.$intern->full_name">
    <p><a href="{{ route('interns.evaluation.show', $intern) }}">← Zurück zur Bewertung</a></p>

    <h1>Etappen</h1>
    <x-intern-header :intern="$intern" compact />

    <p class="text-gray-500">An welchem Tag wurde die Etappe fertig? Leer heißt: noch nicht erreicht.</p>

    @error('milestones')
        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
    @enderror

    <form method="POST" action="{{ route('interns.evaluation.progress.update', $intern) }}">
        @csrf
        @method('PUT')

        <table class="table-fixed">
            <thead>
                <tr>
                    <th class="w-3/5">Etappe</th>
                    <th>erreicht am</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($milestones as $milestone)
                    <tr>
                        <td><label for="milestone_{{ $milestone->id }}" class="font-normal">{{ $milestone->code }} – {{ $milestone->name }}</label></td>
                        <td>
                            <input id="milestone_{{ $milestone->id }}" type="date" name="milestones[{{ $milestone->id }}]"
                                   min="{{ $intern->start_date->format('Y-m-d') }}" max="{{ $intern->end_date->copy()->min(today())->format('Y-m-d') }}"
                                   value="{{ old('milestones.'.$milestone->id, $reachedOn[$milestone->id] ?? '') }}">
                            @error('milestones.'.$milestone->id)
                                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <button type="submit">Speichern</button>
    </form>
</x-layout>
