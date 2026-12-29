@props(['label', 'hint' => null])

{{-- Room on the paper form to write an answer. --}}
<div {{ $attributes->class('flex items-end gap-[2mm]') }}>
    <span class="shrink-0 font-semibold">{{ $label }}@if ($hint) <span class="text-[3mm] font-normal">{{ $hint }}</span>@endif</span>
    <span class="h-[9.5mm] grow border-b border-ink/60"></span>
</div>
