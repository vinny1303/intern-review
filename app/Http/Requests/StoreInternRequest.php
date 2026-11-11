<?php

namespace App\Http\Requests;

use App\Models\Intern;
use App\Models\InternshipType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Prüft das Formular „Praktikant anlegen“, bevor der Controller es zu sehen bekommt.
 *
 * Laravel ruft zuerst authorize() auf, dann rules() und after(). Schlägt etwas fehl, landet der
 * Benutzer mit Fehlermeldungen wieder im Formular und der Controller läuft gar nicht.
 */
class StoreInternRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Nur ein Abteilungsleiter legt Praktikanten an (O2, InternPolicy::create). Sonst gibt es „403 Forbidden“.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Intern::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Der Betreuer muss zur Abteilung gehören, die der angemeldete Benutzer leitet.
     * Das kann auch der Leiter selbst sein (O11).
     *
     * „von“ und „bis“ werden bei allen Zielgruppen eingetragen. Eine Dauer gibt es als Feld nicht,
     * die Wochen berechnet Intern::weeks() aus von und bis (O38).
     *
     * Das Startdatum liegt zwischen dem 01.01.2000 und einem Jahr ab heute (O36).
     * Die Grenze nach oben fängt Tippfehler im Jahr ab: Ein Start im Jahr 9999 ergäbe ein Ende
     * im Jahr 10000, das sich nicht mehr lesen lässt, und Dashboard und Matrix stürzten ab.
     * date_format statt date, weil date aus „20026-11-02“ still den 02.11.2006 macht.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'internship_type_id' => ['required', Rule::exists('internship_types', 'id')],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:+1 year'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'tasks' => ['nullable', 'string'],
            'tool' => ['nullable', 'string', 'max:255'],
            'mentor_id' => [
                'required',
                Rule::exists('users', 'id')->where('department_id', $this->user()->ledDepartment?->id),
            ],
        ];
    }

    /**
     * Prüfungen, die mehrere Felder zusammen betreffen.
     *
     * „bis“ liegt höchstens sechs Monate nach „von“ (O36). Hat die Zielgruppe eine Mindestdauer (min_weeks),
     * dann mindestens so viele volle Wochen danach, beim Praxissemester 9 (10, S. 7; O38). Das geht nur hier, nicht in rules():
     * Eine Regel kann ein anderes Feld nennen, aber nicht damit rechnen.
     *
     * Läuft nur, wenn beide Daten für sich schon gültig sind, sonst würde Carbon::parse()
     * an einer kaputten Eingabe scheitern.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['start_date', 'end_date'])) {
                    return;
                }

                $latestEndDate = Carbon::parse($this->input('start_date'))->addMonthsNoOverflow(6)
                    ->subDay();

                if (Carbon::parse($this->input('end_date'))->gt($latestEndDate)) {
                    $validator->errors()->add(
                        'end_date',
                        "Ein Praktikum dauert höchstens sechs Monate (spätestens {$latestEndDate->format('d.m.Y')}).",
                    );
                }

                $internshipType = InternshipType::find($this->input('internship_type_id'));

                if ($internshipType?->min_weeks !== null) {
                    $earliestEndDate = Carbon::parse($this->input('start_date'))->addWeeks($internshipType->min_weeks)
                        ->subDay();

                    if (Carbon::parse($this->input('end_date'))->lt($earliestEndDate)) {
                        $validator->errors()->add(
                            'end_date',
                            "Diese Zielgruppe verlangt mindestens {$internshipType->min_weeks} Wochen, also bis frühestens {$earliestEndDate->format('d.m.Y')}.",
                        );
                    }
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
            'first_name.required' => 'Bitte den Vornamen eingeben.',
            'first_name.max' => 'Der Vorname darf höchstens 255 Zeichen lang sein.',
            'last_name.required' => 'Bitte den Nachnamen eingeben.',
            'last_name.max' => 'Der Nachname darf höchstens 255 Zeichen lang sein.',
            'start_date.required' => 'Bitte das Startdatum eingeben.',
            'start_date.date_format' => 'Bitte ein gültiges Startdatum eingeben.',
            'start_date.after_or_equal' => 'Das Startdatum darf nicht vor dem 01.01.2000 liegen.',
            'start_date.before_or_equal' => 'Ein Praktikum kann höchstens ein Jahr im Voraus angelegt werden.',
            'end_date.required' => 'Bitte das Enddatum eingeben.',
            'end_date.date_format' => 'Bitte ein gültiges Enddatum eingeben.',
            'end_date.after_or_equal' => 'Das Enddatum darf nicht vor dem Startdatum liegen.',
            'internship_type_id.required' => 'Bitte die Praktikumsart auswählen.',
            'internship_type_id.exists' => 'Diese Praktikumsart gibt es nicht.',
            'tool.max' => 'Das Werkzeug darf höchstens 255 Zeichen lang sein.',
            'mentor_id.required' => 'Bitte einen Betreuer auswählen.',
            'mentor_id.exists' => 'Bitte einen Betreuer aus deiner Abteilung auswählen.',
        ];
    }
}
