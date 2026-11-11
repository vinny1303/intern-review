<?php

namespace App\Http\Controllers;

use App\Models\Intern;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Die Startseite nach der Anmeldung: die Liste der Praktikanten.
 */
class DashboardController extends Controller
{
    /**
     * Zeigt die Praktikanten, die der angemeldete Benutzer sehen darf (Intern::visibleTo).
     *
     * Die Spalte Betreuer bekommt nur der Leiter. Ein Betreuer sieht ohnehin nur seine eigenen Praktikanten.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'interns' => Intern::visibleTo($user)
                ->with(['mentor', 'internshipType', 'evaluation'])
                ->orderByDesc('start_date')
                ->get(),
            'showMentorColumn' => $user->isDepartmentHead(),
        ]);
    }
}
