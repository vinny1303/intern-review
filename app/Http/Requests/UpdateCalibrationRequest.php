<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Speichern des Abschnitts Eichteil: Wurden die drei eingebauten Fehler gefunden?
 */
class UpdateCalibrationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Nur der Betreuer des Praktikanten, solange die Bewertung in Arbeit ist (InternPolicy::evaluate).
     */
    public function authorize(): Response
    {
        return Gate::inspect('evaluate', $this->route('intern'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Je Fehler: gefunden (1), nicht gefunden (0) oder noch offen (leer).
     * Dazu der Prüfblick: leer heißt berechnet, sonst 1 bis 4 oder n.b. von Hand.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'found_error_obvious' => ['nullable', 'boolean'],
            'found_error_edge_case' => ['nullable', 'boolean'],
            'found_error_illogical' => ['nullable', 'boolean'],
            'calibration_grade' => ['nullable', Rule::in(['1', '2', '3', '4', UpdateScoresRequest::NOT_OBSERVED])],
        ];
    }

    /**
     * Deutsche Fehlermeldungen für das Formular.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'calibration_grade.in' => 'Bitte für den Prüfblick „berechnet“, 1 bis 4 oder n.b. wählen.',
        ];
    }
}
