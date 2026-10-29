@props(['value'])
@use('App\Enums\EvaluationThreshold')

{{-- Die Schwelle, wie in der Matrix der Excel: erfüllt grün, nicht erfüllt rot, entfällt grau. Leer zeigt einen Strich. --}}
@if ($value === null)
    <span class="text-gray-400">–</span>
@else
    <span @class([
        'rounded px-1.5 py-0.5 font-medium' => $value !== EvaluationThreshold::NotApplicable,
        'bg-green-100 text-green-800' => $value === EvaluationThreshold::Met,
        'bg-red-100 text-red-800' => $value === EvaluationThreshold::NotMet,
        'text-gray-500' => $value === EvaluationThreshold::NotApplicable,
    ])>{{ $value->label() }}</span>
@endif
