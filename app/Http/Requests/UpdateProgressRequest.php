<?php

namespace App\Http\Requests;

use App\Models\Intern;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Speichern des Abschnitts Etappen (Kurzbogen, 08 S. 6 f.).
 *
 * Das Formular schickt je Etappe ein Feld milestones[Etappe-id] mit dem Tag, an dem sie erreicht wurde.
 * Ein leeres Feld kommt als null an (Laravel macht aus "" null) und heißt: noch nicht erreicht.
 */
class UpdateProgressRequest extends FormRequest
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
     * Get the validation rules that apply to the request.
     *
     * Zu prüfen:
     * - milestones ist ein Array, und als Schlüssel kommen nur die ids der Etappen dieser Zielgruppe vor.
     *   Eine fremde Etappe (andere Zielgruppe) wird abgelehnt.
     * - Jeder Wert ist leer oder ein Tag im Format Y-m-d, im Praktikum (ab „von“, bis „bis“) und nicht in der Zukunft.
     *   Vorbild: observed_on in SaveDailyCardRequest. Die Meldungen dazu stehen schon unten in messages().
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'milestones' => ['array:'.$this->intern()->internshipType->milestones->pluck('id')->join(',')],
            'milestones.*' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:'.$this->intern()->start_date,
                'before_or_equal:'.$this->intern()->end_date,
                'before:tomorrow',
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
        $intern = $this->intern();

        return [
            'milestones.array' => 'Bitte nur die Etappen dieser Zielgruppe eintragen.',
            'milestones.*.date_format' => 'Bitte ein gültiges Datum eingeben.',
            'milestones.*.after_or_equal' => 'Das Datum muss im Praktikum liegen, also ab dem '.$intern->start_date->format('d.m.Y').'.',
            'milestones.*.before_or_equal' => 'Das Datum muss im Praktikum liegen, also bis zum '.$intern->end_date->format('d.m.Y').'.',
            'milestones.*.before' => 'Eine Etappe in der Zukunft ist noch nicht erreicht.',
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
