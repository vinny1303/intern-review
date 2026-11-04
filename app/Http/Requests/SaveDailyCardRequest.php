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
 * 0 bedeutet "kein Strich": Ein leeres Zählfeld zählt als 0. TE ist ein Häkchen: Nicht angekreuzt
 * wird gar nicht mitgeschickt und zählt deshalb auch als 0, also nein (O15).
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
     * Leere Zählfelder werden vor der Prüfung zu 0.
     */
    protected function prepareForValidation(): void
    {
        foreach (array_keys(DailyCard::COUNT_FIELDS) as $field) {
            if ($this->input($field) === null) {
                $this->merge([$field => 0]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Das Datum liegt im Zeitraum des Praktikums und nicht in der Zukunft. Nachtragen für frühere Tage geht (O37).
     * Die Zählfelder sind ganze Zahlen von 0 bis zu ihrem Höchstwert, bei TE also 0 oder 1.
     *
     * "before:tomorrow" statt eines zweiten before_or_equal, damit die Meldung nicht mit der zum Ende des Praktikums zusammenfällt.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $intern = $this->intern();

        return [
            'observed_on' => [
                'required',
                'date',
                'after_or_equal:'.$intern->start_date->toDateString(),
                'before_or_equal:'.$intern->end_date->toDateString(),
                'before:tomorrow',
            ],
            ...array_map(fn (array $countField): array => ['integer', 'min:0', "max:{$countField['max']}"], DailyCard::COUNT_FIELDS),
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Prüfungen, die über die eine Karte hinausgehen.
     *
     * Eine neue Karte gibt es nur, solange noch nicht alle Tageskarten angelegt sind.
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
                $maxDailyCards = $intern->internshipDuration->maxDailyCards();

                if ($currentCard === null && $intern->dailyCards()->count() >= $maxDailyCards) {
                    $validator->errors()->add('observed_on', "Es sind schon alle {$maxDailyCards} Tageskarten angelegt.");

                    return;
                }

                if ($validator->errors()->has('observed_on')) {
                    return;
                }

                $cardOnSameDay = $intern->dailyCards()
                    ->whereDate('observed_on', $this->date('observed_on'))
                    ->when($currentCard, fn ($query) => $query->whereKeyNot($currentCard->id))
                    ->first();

                if ($cardOnSameDay !== null) {
                    $validator->errors()->add('observed_on', "Für diesen Tag gibt es schon die Tageskarte T{$cardOnSameDay->day_number}.");
                }
            },
        ];
    }

    /**
     * Deutsche Fehlermeldungen für das Formular.
     *
     * Laravel nimmt die erste passende Meldung, deshalb stehen note.max und self_tested_count.max vor *.max.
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
            'observed_on.before_or_equal' => 'Das Datum muss im Praktikum liegen, also bis zum '.$intern->end_date->format('d.m.Y').'.',
            'observed_on.before' => 'Für einen Tag in der Zukunft gibt es noch keine Tageskarte.',
            'note.max' => 'Der Satz darf höchstens 500 Zeichen lang sein.',
            'self_tested_count.max' => 'TE wird je Tag nur angekreuzt, nicht gezählt.',
            '*.integer' => 'Bitte eine ganze Zahl eintragen.',
            '*.min' => 'Der Wert darf nicht negativ sein.',
            '*.max' => 'Der Wert darf höchstens 255 sein.',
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
