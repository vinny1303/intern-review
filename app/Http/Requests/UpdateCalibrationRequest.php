<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Speichern des Abschnitts Eichteil: Wurden die drei eingebauten Fehler gefunden?
 */
class UpdateCalibrationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Nur der Betreuer des Praktikanten (InternPolicy::evaluate).
     */
    public function authorize(): bool
    {
        return $this->user()->can('evaluate', $this->route('intern'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Je Fehler: gefunden (1), nicht gefunden (0) oder noch offen (leer).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'found_error_obvious' => ['nullable', 'boolean'],
            'found_error_edge_case' => ['nullable', 'boolean'],
            'found_error_illogical' => ['nullable', 'boolean'],
        ];
    }
}
