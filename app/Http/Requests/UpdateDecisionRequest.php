<?php

namespace App\Http\Requests;

use App\Enums\EvaluationRecommendation;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Speichern des Abschnitts Entscheidung: Empfehlung und Begründung.
 * Bei Zielgruppen ohne Noten nur die Beobachtung, eine Empfehlung gibt es dort nicht (O39).
 *
 * Das Datum der Endabnahme ist nicht dabei. Es setzt die Anwendung, wenn der Leiter freigibt (O26).
 * Schickt jemand final_review_date trotzdem mit, fehlt es in validated() und wird nicht gespeichert.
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
     * Sobald eine Empfehlung gewählt ist, ist die Begründung Pflicht, auch wenn sie dem Vorschlag folgt (O5).
     * „offen“ kommt als leerer Wert an und wird als null gespeichert, "open" selbst wird nicht angenommen (O32).
     * Ohne Noten gibt es keine Empfehlung (O39), dann darf keine mitkommen.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recommendation' => $this->isGraded()
                ? ['nullable', Rule::enum(EvaluationRecommendation::class)->only(EvaluationRecommendation::decisions())]
                : ['prohibited'],
            'justification' => ['nullable', 'string', 'max:2000', 'required_with:recommendation'],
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
            'recommendation.enum' => 'Bitte eine der vorgegebenen Empfehlungen wählen.',
            'recommendation.prohibited' => 'Diese Zielgruppe hat keine Empfehlung.',
            'justification.required_with' => 'Bitte begründe die Empfehlung, auch wenn sie dem Vorschlag folgt.',
            'justification.max' => 'Die Begründung darf höchstens 2000 Zeichen lang sein.',
        ];
    }

    /**
     * Ob die Zielgruppe des Praktikanten Noten hat. Ohne Noten gibt es keine Empfehlung (O39).
     */
    private function isGraded(): bool
    {
        return $this->route('intern')->internshipType->is_graded;
    }
}
