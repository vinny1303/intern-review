<?php

namespace App\Http\Requests;

use App\Models\Criterion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Speichern des Abschnitts Einzelnoten.
 *
 * Das Formular schickt scores[kriterium_id] = "1" bis "4", "nb" (nicht beobachtet) oder leer (offen).
 */
class UpdateScoresRequest extends FormRequest
{
    /**
     * Der Wert für "nicht beobachtet" im Formular.
     */
    public const NOT_OBSERVED = 'nb';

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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'scores' => ['array'],
            'scores.*' => ['nullable', Rule::in(['1', '2', '3', '4', self::NOT_OBSERVED])],
        ];
    }

    /**
     * Zusätzliche Prüfung: Nur Kriterien, die von Hand bewertet werden, dürfen eine Note bekommen.
     * Dazu der Prüfblick, wenn die Zielgruppe einen Eichteil hat: Dann wird er damit überschrieben.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $allowedIds = Criterion::gradable()->pluck('id');

                if ($this->route('intern')->internshipType->has_calibration) {
                    $allowedIds = $allowedIds->merge(Criterion::calculated()->pluck('id'));
                }

                $submittedIds = array_keys((array) $this->input('scores', []));

                if (array_diff($submittedIds, $allowedIds->all()) !== []) {
                    $validator->errors()->add('scores', 'Für dieses Kriterium kann keine Note vergeben werden.');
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
            'scores.*.in' => 'Bitte je Kriterium 1 bis 4, n.b. oder offen wählen.',
        ];
    }
}
