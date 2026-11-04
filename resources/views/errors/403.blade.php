{{-- Die eigene Meldung der Policy, z. B. „abgeschlossen“. Laravels englische Standardmeldung nicht. --}}
@php($reason = $exception->getMessage() === 'This action is unauthorized.' ? null : $exception->getMessage())

<x-layout title="Kein Zugriff">
    <p class="text-gray-500">Fehler 403</p>
    <h1>Kein Zugriff</h1>

    <p>{{ $reason ?? 'Diese Seite darfst du nicht öffnen.' }}</p>
    <p>Das kann zum Beispiel sein, weil</p>
    <ul class="list-disc pl-5">
        <li>der Praktikant nicht zu deiner Abteilung gehört oder du nicht sein Betreuer bist,</li>
        <li>nur der Abteilungsleiter Praktikanten anlegen, Kopfdaten ändern und freigeben darf,</li>
        <li>die Bewertung abgeschlossen ist. Dann lässt sie sich nicht mehr ändern.</li>
    </ul>
    <p>Wenn du meinst, dass du Zugriff haben solltest, sprich deinen Abteilungsleiter an.</p>

    <p><a href="{{ route('dashboard') }}">← Zur Übersicht</a></p>
</x-layout>