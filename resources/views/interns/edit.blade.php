<x-layout :title="'Kopfdaten bearbeiten: '.$intern->full_name">
    <p><a href="{{ route('interns.evaluation.show', $intern) }}">← Zurück zur Bewertung</a></p>

    <h1>Kopfdaten bearbeiten</h1>
    <p class="text-gray-500">{{ $intern->full_name }}</p>

    <form method="POST" action="{{ route('interns.update', $intern) }}">
        @csrf
        @method('PUT')

        @include('interns.form')

        <button type="submit">Speichern</button>
    </form>
</x-layout>
