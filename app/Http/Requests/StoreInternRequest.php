<?php

namespace App\Http\Requests;

use App\Models\Intern;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
     * Fragt die InternPolicy (Teil 1). Ohne Berechtigung gibt es "403 Forbidden".
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Intern::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * - name: Pflicht, Text, höchstens 255 Zeichen
     * - start_date: Pflicht, Datum
     * - end_date: Pflicht, Datum, nicht vor start_date
     * - duration_weeks: Pflicht, eine der Dauern aus der Excel: 1, 2, 3 oder 9
     * - internship_type_id: Pflicht, muss eine vorhandene Praktikumsart sein
     * - tasks: optional, Text
     * - tool: optional, Text, höchstens 255 Zeichen
     * - mentor_id: Pflicht, muss ein Mitglied der Abteilung sein, die der angemeldete
     *   Benutzer leitet, aber nicht er selbst (offener Punkt O12)
     *
     * Tipps: https://laravel.com/docs/validation#available-validation-rules
     * Nützlich sind "required", "nullable", "string", "max:255", "date", "after_or_equal:…",
     * "integer", Rule::in([...]) und Rule::exists('tabelle', 'spalte'). Rule::exists lässt
     * sich mit ->where(...) und ->whereNot(...) weiter einschränken.
     * Der angemeldete Benutzer ist $this->user().
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "name" => ["required","string","max:255"],
            "start_date" => ["required","datetime"],
        ];
    }
}
