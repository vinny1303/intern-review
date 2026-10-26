@props(['value'])
@use('App\Services\EvaluationResult')

{{-- Ein Schnitt, eingefärbt wie in der Matrix der Excel. Leer (noch keine Note) zeigt einen Strich. --}}
@if ($value === null)
    <span class="text-gray-400">–</span>
@else
    <span @class([
        'rounded px-1.5 py-0.5 font-medium',
        'bg-green-100 text-green-800' => $value >= EvaluationResult::HIGHLIGHT_HIGH_FROM,
        'bg-yellow-100 text-yellow-800' => $value >= EvaluationResult::HIGHLIGHT_MEDIUM_FROM && $value < EvaluationResult::HIGHLIGHT_HIGH_FROM,
        'bg-red-100 text-red-800' => $value < EvaluationResult::HIGHLIGHT_MEDIUM_FROM,
    ])>{{ number_format($value, 2, ',', '.') }}</span>
@endif
