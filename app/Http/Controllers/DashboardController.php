<?php

namespace App\Http\Controllers;

use App\Models\Intern;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Zeigt die Praktikanten, die der angemeldete Benutzer sehen darf.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'interns' => Intern::visibleTo($user)
                ->with(['mentor', 'internshipType', 'internshipDuration', 'evaluation'])
                ->orderByDesc('start_date')
                ->get(),
            'showMentorColumn' => $user->isDepartmentHead(),
        ]);
    }
}
