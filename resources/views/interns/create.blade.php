<x-layout title="Praktikant anlegen">
    <h1>Praktikant anlegen</h1>

    <form method="POST" action="{{ route('interns.store') }}">
        @csrf

        @include('interns.form')

        <button type="submit">Speichern</button>
    </form>

    <p><a href="{{ route('dashboard') }}">Zurück zur Übersicht</a></p>
</x-layout>
