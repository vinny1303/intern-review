<?php

namespace App\Http\Requests;

use App\Enums\EvaluationRecommendation;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Speichern des Abschnitts Entscheidung: Empfehlung, Begründung und Endabnahme.
 */
class UpdateDecisionRequest extends FormRequest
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
     * Eine Endabnahme braucht eine Empfehlung und liegt nicht vor dem Beginn des Praktikums.
     * Sobald eine Empfehlung gewählt ist, ist die Begründung Pflicht, auch wenn sie dem Vorschlag folgt (O5).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recommendation' => ['nullable', Rule::enum(EvaluationRecommendation::class), 'required_with:final_review_date'],
            'justification' => ['nullable', 'string', 'max:2000', 'required_with:recommendation'],
            'final_review_date' => [
                'nullable',
                'date',
                'after_or_equal:'.$this->route('intern')->start_date->toDateString(),
            ],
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
            'recommendation.required_with' => 'Für die Endabnahme bitte eine Empfehlung wählen.',
            'recommendation.enum' => 'Bitte eine der vorgegebenen Empfehlungen wählen.',
            'justification.required_with' => 'Bitte begründe die Empfehlung, auch wenn sie dem Vorschlag folgt.',
            'justification.max' => 'Die Begründung darf höchstens 2000 Zeichen lang sein.',
            'final_review_date.date' => 'Bitte ein gültiges Datum eingeben.',
            'final_review_date.after_or_equal' => 'Die Endabnahme kann nicht vor dem Beginn des Praktikums liegen.',
        ];
    }
}
