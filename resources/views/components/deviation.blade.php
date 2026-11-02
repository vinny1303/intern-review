@props(['value'])

{{-- „abweichend“, wenn die Empfehlung vom Vorschlag abweicht (F5). Sonst nichts. --}}
@if ($value)
    <span class="rounded bg-orange-100 px-1.5 py-0.5 font-medium text-orange-800">abweichend</span>
@endif
