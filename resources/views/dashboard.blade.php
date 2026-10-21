<x-layout title="Übersicht">
    <header>
        <h1>Übersicht</h1>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Abmelden</button>
        </form>
    </header>

    <p>Angemeldet als {{ auth()->user()->name }}.</p>
</x-layout>
