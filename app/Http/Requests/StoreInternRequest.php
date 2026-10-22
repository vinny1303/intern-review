<?php

namespace App\Http\Requests;

use App\Models\Intern;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Prüft das Formular "Praktikant anlegen", bevor der Controller es zu sehen bekommt.
 *
 * Laravel ruft zuerst authorize() auf, dann rules(). Schlägt etwas fehl, landet der
 * Benutzer mit Fehlermeldungen wieder im Formular und der Controller läuft gar nicht.
 */
class StoreInternRequest extends FormRequest
{
    /**
     * Die Dauern aus dem Blatt "Listen" der Excel, in Wochen.
     *
     * @var list<int>
     */
    public const DURATIONS_IN_WEEKS = [1, 2, 3, 9];

    /**
     * Determine if the user is authorized to make this request.
     *
     * Fragt die InternPolicy. Ohne Berechtigung gibt es "403 Forbidden".
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Intern::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Der angemeldete Benutzer ist hier immer ein Abteilungsleiter (siehe authorize()).
     * Als Betreuer wählbar ist jedes Mitglied seiner Abteilung, nur der Abteilungsleiter
     * selbst nicht (offener Punkt O12).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'duration_weeks' => ['required', 'integer', Rule::in(self::DURATIONS_IN_WEEKS)],
            'internship_type_id' => ['required', Rule::exists('internship_types', 'id')],
            'tasks' => ['nullable', 'string'],
            'tool' => ['nullable', 'string', 'max:255'],
            'mentor_id' => [
                'required',
                Rule::exists('users', 'id')
                    ->where('department_id', $this->user()->ledDepartment?->id)
                    ->whereNot('id', $this->user()->id),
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
            'first_name.required' => 'Bitte den Vornamen eingeben.',
            'first_name.max' => 'Der Vorname darf höchstens 255 Zeichen lang sein.',
            'last_name.required' => 'Bitte den Nachnamen eingeben.',
            'last_name.max' => 'Der Nachname darf höchstens 255 Zeichen lang sein.',
            'start_date.required' => 'Bitte das Startdatum eingeben.',
            'start_date.date' => 'Bitte ein gültiges Startdatum eingeben.',
            'end_date.required' => 'Bitte das Enddatum eingeben.',
            'end_date.date' => 'Bitte ein gültiges Enddatum eingeben.',
            'end_date.after_or_equal' => 'Das Enddatum darf nicht vor dem Startdatum liegen.',
            'duration_weeks.required' => 'Bitte die Dauer auswählen.',
            'duration_weeks.integer' => 'Bitte eine der vorgegebenen Dauern auswählen.',
            'duration_weeks.in' => 'Bitte eine der vorgegebenen Dauern auswählen.',
            'internship_type_id.required' => 'Bitte die Praktikumsart auswählen.',
            'internship_type_id.exists' => 'Diese Praktikumsart gibt es nicht.',
            'tool.max' => 'Das Werkzeug darf höchstens 255 Zeichen lang sein.',
            'mentor_id.required' => 'Bitte einen Betreuer auswählen.',
            'mentor_id.exists' => 'Bitte einen Betreuer aus deiner Abteilung auswählen.',
        ];
    }
}
