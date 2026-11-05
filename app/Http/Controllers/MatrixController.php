<?php

namespace App\Http\Controllers;

use App\Models\Intern;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MatrixController extends Controller
{
    /**
     * Die Matrix: alle Praktikanten, die der Benutzer sehen darf, nebeneinander zum Vergleich.
     *
     * Eine Ansicht, keine zweite Datenhaltung. Die Schnitte rechnet EvaluationResult beim Aufruf.
     * Sortiert wie die Zeilen der Excel: in der Reihenfolge, in der die Praktika beginnen.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('matrix', [
            'interns' => Intern::visibleTo($user)
                ->with(['mentor', 'internshipType', 'internshipDuration', 'evaluation.scores.criterion', 'evaluation.dailyCards', 'evaluation.weeklyCards'])
                ->orderBy('start_date')
                ->orderBy('id')
                ->get(),
            'showMentorColumn' => $user->isDepartmentHead(),
        ]);
    }
}
