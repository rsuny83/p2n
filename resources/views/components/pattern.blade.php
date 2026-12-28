{{-- Eight-point star lattice, tinted by the current text colour. --}}
@php $patternId = 'p'.Str::random(6); @endphp
<svg {{ $attributes->class('pointer-events-none') }} aria-hidden="true">
    <defs>
        <pattern id="{{ $patternId }}" width="84" height="84" patternUnits="userSpaceOnUse">
            <g fill="none" stroke="currentColor" stroke-width="1">
                <rect x="22" y="22" width="40" height="40" />
                <rect x="22" y="22" width="40" height="40" transform="rotate(45 42 42)" />
                <path d="M42 0v13.7M42 70.3V84M0 42h13.7M70.3 42H84M0 0l22 22M84 0L62 22M0 84l22-22M84 84L62 62" />
            </g>
        </pattern>
    </defs>
    <rect width="100%" height="100%" fill="url(#{{ $patternId }})" />
</svg>
