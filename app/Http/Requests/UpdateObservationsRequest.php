<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Speichern des Abschnitts Belegkarte: Beobachtungstage und ausgezählte Beobachtungen.
 *
 * 0 bedeutet "nichts": Alle Felder starten bei 0, ein leeres Feld zählt ebenfalls als 0.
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
     * Leere Felder werden vor der Prüfung zu 0.
     */
    protected function prepareForValidation(): void
    {
        foreach (['observation_days', ...self::COUNT_FIELDS] as $field) {
            if ($this->input($field) === null) {
                $this->merge([$field => 0]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Alle Werte sind ganze Zahlen von 0 bis 255.
     * TE darf nicht größer sein als die Beobachtungstage, weil der TE-Anteil
     * (TE ÷ Beobachtungstage) sonst über 100 % läge.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $countRules = ['integer', 'min:0', 'max:255'];

        return [
            'observation_days' => $countRules,
            ...array_fill_keys(self::COUNT_FIELDS, $countRules),
            'self_tested_count' => [...$countRules, 'lte:observation_days'],
        ];
    }

    /**
     * Zusätzliche Prüfung: Sobald etwas gezählt ist, braucht es mindestens einen Beobachtungstag.
     *
     * Sonst ließen sich TE-Anteil und AN je Tag nicht berechnen (Division durch 0).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $somethingCounted = collect(self::COUNT_FIELDS)->contains(fn (string $field) => (int) $this->input($field) > 0);

                if ($somethingCounted && (int) $this->input('observation_days') < 1) {
                    $validator->errors()->add(
                        'observation_days',
                        'Sobald etwas gezählt ist, bitte die Beobachtungstage eintragen (mindestens 1).',
                    );
                }
            },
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
            'self_tested_count.lte' => 'TE kann höchstens so groß sein wie die Beobachtungstage.',
            '*.integer' => 'Bitte eine ganze Zahl eintragen.',
            '*.min' => 'Der Wert darf nicht negativ sein.',
            '*.max' => 'Der Wert darf höchstens 255 sein.',
        ];
    }
}
