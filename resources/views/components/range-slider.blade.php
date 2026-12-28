{{-- Two handles on one track. Sends the lowest and highest value as two ordinary fields. --}}
@props(['label', 'from', 'to', 'min', 'max', 'low', 'high', 'icon' => null])

<fieldset data-range {{ $attributes }}>
    <legend class="control-label">{{ $label }}</legend>
    <div class="control range">
        @if ($icon)
            <x-dynamic-component :component="'heroicon-o-'.$icon" class="control-icon" />
        @endif
        <output class="range-value" for="{{ $from }} {{ $to }}">{{ $low }} – {{ $high }}</output>
        <div class="range-track">
            <input id="{{ $from }}" name="{{ $from }}" type="range" min="{{ $min }}" max="{{ $max }}" value="{{ $low }}" aria-label="{{ $label }}: lowest">
            <input id="{{ $to }}" name="{{ $to }}" type="range" min="{{ $min }}" max="{{ $max }}" value="{{ $high }}" aria-label="{{ $label }}: highest">
        </div>
    </div>
</fieldset>
