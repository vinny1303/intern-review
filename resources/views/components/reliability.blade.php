@props(['value'])
@use('App\Enums\EvaluationReliability')

{{-- Belastbar?, wie in der Matrix der Excel: „nicht belastbar“ fällt rot ins Auge. Leer zeigt einen Strich. --}}
@if ($value === null)
    <span class="text-gray-400">–</span>
@else
    <span @class([
        'rounded px-1.5 py-0.5 font-medium bg-red-100 text-red-800' => $value === EvaluationReliability::NotReliable,
        'text-gray-500' => $value === EvaluationReliability::NotApplicable,
    ])>{{ $value->label() }}</span>
@endif
