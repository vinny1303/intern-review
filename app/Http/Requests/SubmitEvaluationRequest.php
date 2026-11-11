<?php

namespace App\Http\Requests;

use App\Enums\EvaluationAskedWhenStuck;
use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationSelfTyping;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Abschließen der Bewertung durch den Betreuer (O26): Entscheidung bzw. Kurzbogen speichern, dann zur Prüfung an den Leiter.
 *
 * Anders als beim Speichern (UpdateDecisionRequest) muss hier alles ausgefüllt sein.
 * „confirmed“ kommt vom Button „Trotzdem abschließen“ und wird nicht geprüft, nur gelesen ($request->boolean('confirmed')).
 */
class SubmitEvaluationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Nur der Betreuer des Praktikanten, solange die Bewertung in Arbeit ist (InternPolicy::evaluate).
     * Eine abgeschlossene Bewertung lässt sich also nicht noch einmal abschließen.
     */
    public function authorize(): Response
    {
        return Gate::inspect('evaluate', $this->route('intern'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Mit Noten: Empfehlung und Begründung sind Pflicht, „offen“ reicht nicht, denn es heißt noch nicht entschieden (O32).
     * Die Felder des Kurzbogens sind verboten.
     *
     * Ohne Noten: keine Empfehlung (O39). Pflicht sind die Beobachtung und die vier Fragen des Kurzbogens (08, S. 6 f.; O42).
     * „umgeschwenkt auf“ ist nur Pflicht, wenn KI-Nutzung festgestellt wurde: required_if:ai_use_detected,1 heißt
     * „Pflicht, wenn ai_use_detected den Wert 1 (ja) hat“. Das Formular schickt bei ja 1, bei nein 0.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->isGraded()) {
            return [
                'recommendation' => ['required', Rule::enum(EvaluationRecommendation::class)->only(EvaluationRecommendation::decisions())],
                'justification' => ['required', 'string', 'max:2000', 'required_with:recommendation'],
                'self_typing' => ['prohibited'],
                'asked_when_stuck' => ['prohibited'],
                'tried_beyond_task' => ['prohibited'],
                'ai_use_detected' => ['prohibited'],
                'ai_switched_to' => ['prohibited'],
            ];
        }

        return [
            'recommendation' => ['prohibited'],
            'justification' => ['required', 'string', 'max:2000'],
            'self_typing' => ['required', Rule::enum(EvaluationSelfTyping::class)],
            'asked_when_stuck' => ['required', Rule::enum(EvaluationAskedWhenStuck::class)],
            'tried_beyond_task' => ['required', 'boolean'],
            'ai_use_detected' => ['required', 'boolean'],
            'ai_switched_to' => ['required_if:ai_use_detected,1', 'nullable', 'string', 'max:255'],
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
            'recommendation.required' => 'Zum Abschließen bitte entscheiden: weiterverfolgen oder nicht weiterverfolgen.',
            'recommendation.enum' => 'Bitte eine der vorgegebenen Empfehlungen wählen.',
            'recommendation.prohibited' => 'Diese Zielgruppe hat keine Empfehlung.',
            'justification.required' => $this->isGraded()
                ? 'Zum Abschließen bitte die Empfehlung begründen.'
                : 'Zum Abschließen bitte die Beobachtung eintragen.',
            'justification.max' => 'Die Begründung darf höchstens 2000 Zeichen lang sein.',
            ...UpdateDecisionRequest::shortFormMessages(),
            'self_typing.required' => 'Zum Abschließen bitte alle Fragen zur Beobachtung beantworten.',
            'asked_when_stuck.required' => 'Zum Abschließen bitte alle Fragen zur Beobachtung beantworten.',
            'tried_beyond_task.required' => 'Zum Abschließen bitte alle Fragen zur Beobachtung beantworten.',
            'ai_use_detected.required' => 'Zum Abschließen bitte alle Fragen zur Beobachtung beantworten.',
            'ai_switched_to.required_if' => 'Bei KI-Nutzung bitte eintragen, worauf umgeschwenkt wurde.',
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
