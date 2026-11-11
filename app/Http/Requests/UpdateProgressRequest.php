<?php

namespace App\Http\Requests;

use App\Models\Intern;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Speichern des Abschnitts Etappen bei Zielgruppen ohne Noten (Kurzbogen, 08, S. 6 f.; O41).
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
     * „array:“ mit den ids der Etappen dieser Zielgruppe lässt nur diese als Schlüssel in milestones zu.
     * Eine Etappe einer anderen Zielgruppe wird so abgelehnt.
     *
     * Jeder Tag ist leer oder liegt im Praktikum (ab „von“, bis „bis“) und nicht in der Zukunft, wie bei der Tageskarte.
     * „before:tomorrow“ statt eines zweiten before_or_equal: Laravel sucht die Meldung über den Namen der Regel,
     * so bekommt ein Tag in der Zukunft eine eigene Meldung und nicht die zum Ende des Praktikums.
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
