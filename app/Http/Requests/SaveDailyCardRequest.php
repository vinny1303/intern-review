<?php

namespace App\Http\Requests;

use App\Models\DailyCard;
use App\Models\Intern;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * Speichern einer Tageskarte, neu oder geändert.
 *
 * Jedes Kürzel ist ein Häkchen (O15): angekreuzt ist 1. Nicht angekreuzt wird gar nicht mitgeschickt
 * und zählt deshalb als 0, also nein.
 */
class SaveDailyCardRequest extends FormRequest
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
     * Nicht angekreuzte Kürzel werden vor der Prüfung zu 0, nur die, die es bei der Zielgruppe gibt (InternshipType::observationFields).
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
     * Das Datum liegt im Zeitraum des Praktikums und nicht in der Zukunft. Nachtragen für frühere Tage geht (O37).
     * Tageskarten gibt es nur in Woche 1 und 2, ab Woche 3 gilt die Wochenkarte (Intern::lastDailyCardDay).
     * Jedes Kürzel ist 0 oder 1, angekreuzt oder nicht. Ohne Noten gibt es nur NF, AN und KO
     * (InternshipType::observationFields), die anderen Kürzel dürfen nicht mitkommen.
     *
     * „before:tomorrow“ statt eines zweiten before_or_equal: Laravel sucht die Meldung über den Namen der Regel,
     * so bekommt ein Tag in der Zukunft eine eigene Meldung und nicht die zum Ende von Woche 2 oder des Praktikums.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $intern = $this->intern();
        $observationFields = array_keys($intern->internshipType->observationFields());
        $otherFields = array_diff(array_keys(DailyCard::COUNT_FIELDS), $observationFields);

        return [
            'observed_on' => [
                'required',
                'date',
                'after_or_equal:'.$intern->start_date->toDateString(),
                'before_or_equal:'.$intern->lastDailyCardDay()->toDateString(),
                'before:tomorrow',
            ],
            ...array_fill_keys($observationFields, ['in:0,1']),
            ...array_fill_keys($otherFields, ['prohibited']),
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Prüfungen, die über die eine Karte hinausgehen.
     *
     * Eine neue Karte gibt es nur, solange noch nicht alle Tageskarten angelegt sind.
     * Tageskarten gibt es nur von Montag bis Freitag: Ausgefüllt wird die Karte im Tagesabschluss,
     * zwei Wochen sind T1 bis T10 (09, S. 1 f.). Jede Woche des Praktikums hat genau 5 Werktage, das passt zu 5 Karten je Woche.
     * Je Datum gibt es höchstens eine Tageskarte, sonst zählte derselbe Tag doppelt.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $intern = $this->intern();
                $currentCard = $this->route('dailyCard');
                $maxDailyCards = $intern->maxDailyCards();

                if ($currentCard === null && $intern->dailyCards()->count() >= $maxDailyCards) {
                    $validator->errors()->add('observed_on', "Es sind schon alle {$maxDailyCards} Tageskarten angelegt.");

                    return;
                }

                if ($validator->errors()->has('observed_on')) {
                    return;
                }

                if ($this->date('observed_on')->isWeekend()) {
                    $validator->errors()->add('observed_on', 'Tageskarten gibt es nur von Montag bis Freitag.');

                    return;
                }

                $cardOnSameDay = $intern->dailyCards()
                    ->whereDate('observed_on', $this->date('observed_on'))
                    ->when($currentCard, fn ($query) => $query->whereKeyNot($currentCard->id))
                    ->first();

                if ($cardOnSameDay !== null) {
                    $validator->errors()->add('observed_on', "Für diesen Tag gibt es schon die Tageskarte T{$cardOnSameDay->dayNumber()}.");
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
        $intern = $this->intern();

        return [
            'observed_on.required' => 'Bitte das Datum eingeben.',
            'observed_on.date' => 'Bitte ein gültiges Datum eingeben.',
            'observed_on.after_or_equal' => 'Das Datum muss im Praktikum liegen, also ab dem '.$intern->start_date->format('d.m.Y').'.',
            'observed_on.before_or_equal' => $intern->lastDailyCardDay()->lt($intern->end_date)
                ? 'Tageskarten gibt es in Woche 1 und 2, also bis zum '.$intern->lastDailyCardDay()->format('d.m.Y').'. Ab Woche 3 gilt die Wochenkarte.'
                : 'Das Datum muss im Praktikum liegen, also bis zum '.$intern->end_date->format('d.m.Y').'.',
            'observed_on.before' => 'Für einen Tag in der Zukunft gibt es noch keine Tageskarte.',
            'note.max' => 'Der Satz darf höchstens 500 Zeichen lang sein.',
            '*.in' => 'Jedes Kürzel wird je Tag nur angekreuzt, nicht gezählt.',
            '*.prohibited' => 'Dieses Kürzel gibt es bei dieser Zielgruppe nicht.',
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
