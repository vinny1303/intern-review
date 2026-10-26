@props(['value'])
@use('App\Enums\EvaluationRecommendation')

{{-- Die Empfehlung, eingefärbt wie in der Matrix der Excel. Noch nicht entschieden zeigt einen Strich. --}}
@if ($value === null)
    <span class="text-gray-400">–</span>
@else
    <span @class([
        'rounded px-1.5 py-0.5 font-medium',
        'bg-green-100 text-green-800' => $value === EvaluationRecommendation::Pursue,
        'bg-yellow-100 text-yellow-800' => $value === EvaluationRecommendation::Open,
        'bg-red-100 text-red-800' => $value === EvaluationRecommendation::DoNotPursue,
    ])>{{ $value->label() }}</span>
@endif
