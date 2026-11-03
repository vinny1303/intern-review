<?php

namespace App\Http\Requests;

use App\Models\Intern;
use App\Models\InternshipDuration;
use App\Models\InternshipType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Prüft das Formular "Praktikant anlegen", bevor der Controller es zu sehen bekommt.
 *
 * Laravel ruft zuerst authorize() auf, dann rules(). Schlägt etwas fehl, landet der
 * Benutzer mit Fehlermeldungen wieder im Formular und der Controller läuft gar nicht.
 */
class StoreInternRequest extends FormRequest
{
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
     * Der Betreuer muss zur Abteilung gehören, die der angemeldete Benutzer leitet.
     * Das kann auch der Leiter selbst sein (O11).
     *
     * "bis" wird nur bei Zielgruppen wie dem Praxissemester eingetragen. Sonst fällt es
     * aus den geprüften Daten heraus (exclude), und der Controller berechnet es.
     *
     * Das Startdatum liegt zwischen dem 01.01.2000 und einem Jahr ab heute (vorläufig, O36).
     * Die Grenze nach oben fängt Tippfehler im Jahr ab: Ein Start im Jahr 9999 ergäbe ein Ende
     * im Jahr 10000, das sich nicht mehr lesen lässt, und Dashboard und Matrix stürzten ab.
     * date_format statt date, weil date aus "20026-11-02" still den 02.11.2006 macht.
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
            'internship_duration_id' => ['required', Rule::exists('internship_durations', 'id')],
            'end_date' => [
                Rule::excludeIf(fn (): bool => ! $this->selectedInternshipType()?->requires_end_date),
                'required',
                'date_format:Y-m-d',
                'after_or_equal:start_date',
            ],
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
     * Beim Praxissemester liegt "bis" frühestens am Ende der gewählten Dauer und höchstens
     * sechs Monate nach dem Beginn (vorläufig, O36). Das geht nur hier, nicht in rules(): Eine Regel
     * kann ein anderes Feld nennen, aber nicht damit rechnen. "+1 year" in einer Regel zählt ab heute.
     *
     * Läuft nur, wenn die beteiligten Felder für sich schon gültig sind, sonst würde Carbon::parse()
     * an einer kaputten Eingabe scheitern.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $duration = InternshipDuration::find($this->input('internship_duration_id'));

                if (! $this->selectedInternshipType()?->requires_end_date || $duration === null
                    || $validator->errors()->hasAny(['start_date', 'end_date'])) {
                    return;
                }

                $earliestEndDate = $duration->lastDayFrom(Carbon::parse($this->input('start_date')));

                if (Carbon::parse($this->input('end_date'))->lt($earliestEndDate)) {
                    $validator->errors()->add(
                        'end_date',
                        "Das Enddatum darf nicht vor dem Ende der Dauer liegen (frühestens {$earliestEndDate->format('d.m.Y')}).",
                    );
                }

                $latestEndDate = Carbon::parse($this->input('start_date'))->addMonthsNoOverflow(6)
                    ->subDay();

                if (Carbon::parse($this->input('end_date'))->gt($latestEndDate)) {
                    $validator->errors()->add(
                        'end_date',
                        "Ein Praktikum dauert höchstens sechs Monate (spätestens {$latestEndDate->format('d.m.Y')}).",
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
            'internship_duration_id.required' => 'Bitte die Dauer auswählen.',
            'internship_duration_id.exists' => 'Diese Dauer gibt es nicht.',
            'internship_type_id.required' => 'Bitte die Praktikumsart auswählen.',
            'internship_type_id.exists' => 'Diese Praktikumsart gibt es nicht.',
            'tool.max' => 'Das Werkzeug darf höchstens 255 Zeichen lang sein.',
            'mentor_id.required' => 'Bitte einen Betreuer auswählen.',
            'mentor_id.exists' => 'Bitte einen Betreuer aus deiner Abteilung auswählen.',
        ];
    }

    /**
     * Die im Formular gewählte Zielgruppe, oder null, wenn keine gültige gewählt ist.
     */
    protected function selectedInternshipType(): ?InternshipType
    {
        return InternshipType::find($this->input('internship_type_id'));
    }
}
