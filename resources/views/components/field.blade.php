{{-- Label, icon, control and error in one. Put a select or textarea in the slot, or leave it empty for an input. --}}
@props(['name', 'label', 'icon' => null, 'type' => 'text', 'value' => null])

<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="control-label">{{ $label }}</label>
    <div class="control">
        @if ($icon)
            <x-dynamic-component :component="'heroicon-o-'.$icon" class="control-icon" />
        @endif
        @if ($slot->isEmpty())
            <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror {{ $attributes->except('class')->class('control-input') }}>
        @else
            {{ $slot }}
        @endif
    </div>
    @error($name)<p id="{{ $name }}-error" class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror
</div>
