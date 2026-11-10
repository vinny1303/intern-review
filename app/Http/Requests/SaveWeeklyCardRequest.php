<?php

namespace App\Http\Requests;

use App\Models\DailyCard;
use App\Models\Intern;
use App\Models\WeeklyCard;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Speichern einer Wochenkarte, neu oder geändert (09, S. 3).
 *
 * Je Kürzel steht da, an wie vielen Tagen der Woche es vorkam, 0 bis 5. Ein leeres Feld zählt als 0.
 * Tickets und Reviewbefunde gibt es nur bei Zielgruppen mit has_review_findings (Praxissemester).
 */
class SaveWeeklyCardRequest extends FormRequest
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
     * Leere Kürzel werden vor der Prüfung zu 0, nur die, die es bei der Zielgruppe gibt (InternshipType::observationFields).
     * Die anderen bleiben weg, sonst schlüge bei ihnen prohibited an.
     */
    protected function prepareForValidation(): void
    {
        foreach (array_keys($this->intern()->internshipType->observationFields()) as $field) {
            if ($this->input($field) === null) {
                $this->merge([$field => 0]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Die Woche muss es beim Praktikum geben: ab W3 bis zur letzten, auch angefangenen Woche des Praktikums (Intern::weeklyCardWeeks).
     * Ohne Tickets und Reviewbefunde bei der Zielgruppe dürfen sie nicht mitkommen.
     * Ohne Noten gibt es nur NF, AN und KO (InternshipType::observationFields), die anderen Kürzel dürfen nicht mitkommen.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $intern = $this->intern();
        $projectFieldRules = $intern->internshipType->has_review_findings
            ? ['nullable', 'integer', 'between:0,999']
            : ['prohibited'];
        $observationFields = array_keys($intern->internshipType->observationFields());
        $otherFields = array_diff(array_keys(DailyCard::COUNT_FIELDS), $observationFields);

        return [
            'week' => ['required', 'integer', Rule::in($intern->weeklyCardWeeks())],
            ...array_fill_keys($observationFields, ['integer', 'between:0,'.WeeklyCard::MAX_DAYS_PER_WEEK]),
            ...array_fill_keys($otherFields, ['prohibited']),
            'note' => ['nullable', 'string', 'max:500'],
            'closed_tickets_count' => $projectFieldRules,
            ...array_fill_keys(array_keys(WeeklyCard::REVIEW_FIELDS), $projectFieldRules),
        ];
    }

    /**
     * Prüfungen, die über die eine Karte hinausgehen.
     *
     * Eine Woche in der Zukunft hat noch keine Karte, wie bei den Tageskarten (O37).
     * Je Woche gibt es höchstens eine Wochenkarte.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('week')) {
                    return;
                }

                $intern = $this->intern();
                $week = $this->integer('week');

                if ($intern->weekStartsOn($week)->isAfter(today())) {
                    $validator->errors()->add('week', "Für W{$week} gibt es noch keine Wochenkarte, die Woche beginnt erst am {$intern->weekStartsOn($week)->format('d.m.Y')}.");

                    return;
                }

                $currentCard = $this->route('weeklyCard');
                $cardInSameWeek = $intern->weeklyCards()
                    ->where('week', $week)
                    ->when($currentCard, fn ($query) => $query->whereKeyNot($currentCard->id))
                    ->exists();

                if ($cardInSameWeek) {
                    $validator->errors()->add('week', "Für W{$week} gibt es schon eine Wochenkarte.");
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
        $maxDays = WeeklyCard::MAX_DAYS_PER_WEEK;

        // Tickets und Reviewbefunde haben eigene Meldungen. Sie stehen vorn: Laravel nimmt die erste passende Meldung
        // in dieser Liste, und *.between oder *.prohibited weiter unten passen auch auf sie.
        $projectFieldMessages = [];
        foreach (['closed_tickets_count', ...array_keys(WeeklyCard::REVIEW_FIELDS)] as $field) {
            $projectFieldMessages[$field.'.between'] = 'Bitte eine Zahl von 0 bis 999 eintragen.';
            $projectFieldMessages[$field.'.prohibited'] = 'Tickets und Reviewbefunde gibt es nur beim Praxissemester.';
        }

        return [
            ...$projectFieldMessages,
            'week.required' => 'Bitte die Woche wählen.',
            'week.integer' => 'Bitte eine der angebotenen Wochen wählen.',
            'week.in' => 'Diese Woche hat bei diesem Praktikum keine Wochenkarte.',
            '*.integer' => 'Bitte eine ganze Zahl eintragen.',
            '*.between' => "Je Kürzel höchstens an {$maxDays} Tagen der Woche, also 0 bis {$maxDays}.",
            '*.prohibited' => 'Dieses Kürzel gibt es bei dieser Zielgruppe nicht.',
            'note.max' => 'Der Text darf höchstens 500 Zeichen lang sein.',
        ];
    }

    /**
     * Der Praktikant aus der Adresse.
     */
    private function intern(): Intern
    {
        return $this->route('intern');
    }
}
