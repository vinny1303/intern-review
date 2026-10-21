<x-layout title="Anmelden">
    <h1>Anmelden</h1>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <label for="email">E-Mail</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        @error('email')
            <p class="error">{{ $message }}</p>
        @enderror

        <label for="password">Passwort</label>
        <input id="password" type="password" name="password" required autocomplete="current-password">
        @error('password')
            <p class="error">{{ $message }}</p>
        @enderror

        <button type="submit">Anmelden</button>
    </form>
</x-layout>
