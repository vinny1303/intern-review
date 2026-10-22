<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Speichern des Abschnitts Belegkarte: Beobachtungstage und ausgezählte Beobachtungen.
 */
class UpdateObservationsRequest extends FormRequest
{
    /**
     * Die Zählfelder der Belegkarte (NF, TE, AN, KO, SF, EI).
     *
     * @var list<string>
     */
    public const COUNT_FIELDS = [
        'asked_unprompted_count',
        'self_tested_count',
        'needed_push_count',
        'talked_to_colleagues_count',
        'found_own_errors_count',
        'extra_initiative_count',
    ];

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
     * Alle Werte sind optional, ganze Zahlen und nicht negativ.
     * - Beobachtungstage sind, wenn eingetragen, mindestens 1. Bei 0 Tagen wurde nichts beobachtet,
     *   und TE-Anteil und AN je Tag ließen sich nicht berechnen (Division durch 0).
     * - Sobald eine Anzahl eingetragen ist, sind die Beobachtungstage Pflicht.
     * - TE darf nicht größer sein als die Beobachtungstage, weil der TE-Anteil
     *   (TE ÷ Beobachtungstage) sonst über 100 % läge.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $countRules = ['nullable', 'integer', 'min:0', 'max:255'];

        return [
            'observation_days' => ['nullable', 'integer', 'min:1', 'max:255', 'required_with:'.implode(',', self::COUNT_FIELDS)],
            ...array_fill_keys(self::COUNT_FIELDS, $countRules),
            'self_tested_count' => [...$countRules, 'lte:observation_days'],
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
            'observation_days.required_with' => 'Bitte die Beobachtungstage eintragen, sobald eine Anzahl eingetragen ist.',
            'observation_days.min' => 'Es muss mindestens 1 Beobachtungstag eingetragen sein. Ohne Beobachtung bitte leer lassen.',
            'self_tested_count.lte' => 'TE kann höchstens so groß sein wie die Beobachtungstage.',
            '*.integer' => 'Bitte eine ganze Zahl eintragen.',
            '*.min' => 'Der Wert darf nicht negativ sein.',
            '*.max' => 'Der Wert darf höchstens 255 sein.',
        ];
    }
}
