<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Einfacher Login mit E-Mail und Passwort.
 *
 * Bewusst schlank gehalten: Später übernimmt die Plattform die Anmeldung (Konzept, Kapitel 7).
 */
class LoginController extends Controller
{
    /**
     * Zeigt das Login-Formular.
     */
    public function create(): View
    {
        return view('login');
    }

    /**
     * Meldet den Benutzer an.
     *
     * Gegen zu viele Versuche hilft throttle:5,1 an der Route (routes/web.php): höchstens 5 je Minute.
     * Nach der Anmeldung bekommt die Sitzung eine neue ID, damit eine vorher untergeschobene nicht weiter gilt.
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Bitte die E-Mail-Adresse eingeben.',
            'email.email' => 'Bitte eine gültige E-Mail-Adresse eingeben.',
            'password.required' => 'Bitte das Passwort eingeben.',
        ]);

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => 'E-Mail-Adresse oder Passwort ist falsch.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Meldet den Benutzer ab.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
