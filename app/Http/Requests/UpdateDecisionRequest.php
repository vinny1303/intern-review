<?php

namespace App\Http\Requests;

use App\Enums\EvaluationRecommendation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Speichern des Abschnitts Entscheidung: Empfehlung, Begründung und Endabnahme.
 */
class UpdateDecisionRequest extends FormRequest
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
     * Eine Endabnahme braucht eine Empfehlung und liegt nicht vor dem Beginn des Praktikums.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recommendation' => ['nullable', Rule::enum(EvaluationRecommendation::class), 'required_with:final_review_date'],
            'justification' => ['nullable', 'string', 'max:2000'],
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
            'justification.max' => 'Die Begründung darf höchstens 2000 Zeichen lang sein.',
            'final_review_date.date' => 'Bitte ein gültiges Datum eingeben.',
            'final_review_date.after_or_equal' => 'Die Endabnahme kann nicht vor dem Beginn des Praktikums liegen.',
        ];
    }
}
