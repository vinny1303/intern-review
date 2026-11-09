<?php

namespace App\Http\Requests;

use App\Models\DailyCard;
use App\Models\Intern;
use App\Models\WeeklyCard;
use Illuminate\Validation\Validator;

/**
 * Prüft das Formular "Kopfdaten bearbeiten" (F2).
 *
 * Es gelten dieselben Regeln wie beim Anlegen, auch die Grenzen beim Zeitraum (O36).
 * Dazu kommt eine Prüfung, die es beim Anlegen nicht braucht: Es kann schon Tages- und Wochenkarten geben (O38).
 */
class UpdateInternRequest extends StoreInternRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Fragt die InternPolicy: nur der Leiter der Abteilung, nur solange die Bewertung in Arbeit ist.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->intern());
    }

    /**
     * Die Prüfungen vom Anlegen und dazu die der vorhandenen Tages- und Wochenkarten.
     *
     * Ändert der Leiter von oder bis, dürfen keine Tageskarten außerhalb von Woche 1 und 2 des neuen Zeitraums liegen,
     * es dürfen nicht mehr Tageskarten da sein, als der neue Zeitraum erlaubt, und jede Wochenkarte braucht ihre Woche.
     * Löschen oder verschieben darf die Karten nur der Betreuer (O3), deshalb sagt die Meldung, welche es sind, und wer sie ändert.
     *
     * Gerechnet wird mit einem Praktikanten, der nur im Speicher den neuen Zeitraum hat ($newPeriod).
     * So stehen die Regeln weiter nur in Intern.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            ...parent::after(),
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['start_date', 'end_date'])) {
                    return;
                }

                // der Praktikant mit dem neuen Zeitraum, nur zum Rechnen, nicht gespeichert
                $newPeriod = new Intern([
                    'start_date' => $this->input('start_date'),
                    'end_date' => $this->input('end_date'),
                ]);

                // nach Datum sortiert, der Platz in der Liste ist die Nummer T1, T2, … (O31)
                $dailyCards = $this->intern()->dailyCards()->orderBy('observed_on')->get()->values();

                if ($dailyCards->count() > $newPeriod->maxDailyCards()) {
                    $validator->errors()->add(
                        'daily_cards',
                        "Es gibt schon {$dailyCards->count()} Tageskarten, bei {$newPeriod->durationLabel()} sind höchstens {$newPeriod->maxDailyCards()} möglich. "
                            .'Der Betreuer muss zuerst welche auf der Seite Belegkarte löschen.',
                    );
                }

                // Tageskarten gibt es nur in Woche 1 und 2, gerechnet mit dem neuen Zeitraum (Intern::lastDailyCardDay)
                $lastDailyCardDay = $newPeriod->lastDailyCardDay();
                $cardsOutside = $dailyCards->reject(fn (DailyCard $card): bool => $card->observed_on->between($newPeriod->start_date, $lastDailyCardDay));

                if ($cardsOutside->isNotEmpty()) {
                    $list = $cardsOutside
                        ->map(fn (DailyCard $card, int $index): string => 'T'.($index + 1)." ({$card->observed_on->format('d.m.Y')})")
                        ->join(', ', ' und ');

                    $validator->errors()->add('daily_cards', $cardsOutside->count() === 1
                        ? "Die Tageskarte {$list} läge nicht mehr in Woche 1 oder 2 des neuen Zeitraums. Der Betreuer muss sie zuerst auf der Seite Belegkarte ändern oder löschen."
                        : "Die Tageskarten {$list} lägen nicht mehr in Woche 1 oder 2 des neuen Zeitraums. Der Betreuer muss sie zuerst auf der Seite Belegkarte ändern oder löschen.");
                }

                // Wochenkarten nur für Wochen, die es im neuen Zeitraum gibt (Intern::weeklyCardWeeks)
                $weeklyCardsOutside = $this->intern()->weeklyCards()->orderBy('week')->get()
                    ->reject(fn (WeeklyCard $card): bool => in_array($card->week, $newPeriod->weeklyCardWeeks(), true));

                if ($weeklyCardsOutside->isNotEmpty()) {
                    $list = $weeklyCardsOutside->map(fn (WeeklyCard $card): string => "W{$card->week}")->join(', ', ' und ');

                    $validator->errors()->add('weekly_cards', $weeklyCardsOutside->count() === 1
                        ? "Die Wochenkarte {$list} gäbe es bei {$newPeriod->durationLabel()} nicht mehr. Der Betreuer muss sie zuerst auf der Seite Belegkarte löschen."
                        : "Die Wochenkarten {$list} gäbe es bei {$newPeriod->durationLabel()} nicht mehr. Der Betreuer muss sie zuerst auf der Seite Belegkarte löschen.");
                }
            },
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
