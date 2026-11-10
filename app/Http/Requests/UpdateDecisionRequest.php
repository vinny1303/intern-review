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
 * Speichern des Abschnitts Entscheidung: Empfehlung und Begründung.
 * Bei Zielgruppen ohne Noten nur die Beobachtung, eine Empfehlung gibt es dort nicht (O39).
 *
 * Das Datum der Endabnahme ist nicht dabei. Es setzt die Anwendung, wenn der Leiter freigibt (O26).
 * Schickt jemand final_review_date trotzdem mit, fehlt es in validated() und wird nicht gespeichert.
 */
class UpdateDecisionRequest extends FormRequest
{
    /**
     * Die Felder des Kurzbogens bei Zielgruppen ohne Noten (08, S. 6 f.; O42), ohne die Beobachtung (justification).
     */
    public const SHORT_FORM_FIELDS = ['self_typing', 'asked_when_stuck', 'tried_beyond_task', 'ai_use_detected', 'ai_switched_to'];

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
     * Noch zu ergänzen, der Kurzbogen bei Zielgruppen ohne Noten (08, S. 6 f.; O42), jede Antwort darf noch offen (leer) sein:
     * - self_typing und asked_when_stuck: einer der Werte aus EvaluationSelfTyping bzw. EvaluationAskedWhenStuck (Rule::enum)
     * - tried_beyond_task und ai_use_detected: ja oder nein (boolean)
     * - ai_switched_to: Text, höchstens 255 Zeichen
     * Mit Noten gibt es den Kurzbogen nicht, dann sind alle fünf prohibited, wie die Empfehlung ohne Noten.
     * Die Meldungen stehen schon unten in messages().
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->isGraded()) {
            return [
                'recommendation' => ['nullable', Rule::enum(EvaluationRecommendation::class)->only(EvaluationRecommendation::decisions())],
                'justification' => ['nullable', 'string', 'max:2000', 'required_with:recommendation'],
                "self_typing" => ["prohibited"],
                "asked_when_stuck" => ["prohibited"],
                "tried_beyond_task" => ["prohibited"],
                "ai_use_detected" => ["prohibited"],
                "ai_switched_to" => ["prohibited"],
            ];
        }

        return [
            'recommendation' => ['prohibited'],
            'justification' => ['nullable', 'string', 'max:2000', 'required_with:recommendation'],
            "self_typing" => ["nullable", Rule::enum(EvaluationSelfTyping::class)],
            "asked_when_stuck" => ["nullable", Rule::enum(EvaluationAskedWhenStuck::class)],
            "tried_beyond_task" => ["nullable", "boolean"],
            "ai_use_detected" => ["nullable", "boolean"],
            "ai_switched_to" => ["nullable", "boolean"],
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
            ...self::shortFormMessages(),
        ];
    }

    /**
     * Die Meldungen zum Kurzbogen, gleich beim Speichern und beim Abschließen (SubmitEvaluationRequest).
     *
     * @return array<string, string>
     */
    public static function shortFormMessages(): array
    {
        $messages = [
            'self_typing.enum' => 'Bitte eine der vorgegebenen Antworten wählen.',
            'asked_when_stuck.enum' => 'Bitte eine der vorgegebenen Antworten wählen.',
            'tried_beyond_task.boolean' => 'Bitte ja oder nein wählen.',
            'ai_use_detected.boolean' => 'Bitte ja oder nein wählen.',
            'ai_switched_to.max' => 'Der Text darf höchstens 255 Zeichen lang sein.',
        ];

        foreach (self::SHORT_FORM_FIELDS as $field) {
            $messages[$field.'.prohibited'] = 'Den Kurzbogen gibt es nur bei Zielgruppen ohne Noten.';
        }

        return $messages;
    }

    /**
     * Ob die Zielgruppe des Praktikanten Noten hat. Ohne Noten gibt es keine Empfehlung (O39).
     */
    private function isGraded(): bool
    {
        return $this->route('intern')->internshipType->is_graded;
    }
}
