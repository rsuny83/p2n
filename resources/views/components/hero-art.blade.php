{{-- Fills an arch with the hero photo from the brand settings, or with a night sky until one is set. --}}
@if ($brand->heroImageUrl())
    <img src="{{ $brand->heroImageUrl() }}" alt="" fetchpriority="high" {{ $attributes->class('size-full object-cover') }}>
@else
    <svg viewBox="50 54 320 456" preserveAspectRatio="xMidYMax slice" fill="none" aria-hidden="true" {{ $attributes->class('size-full text-accent') }}>
        <rect x="50" y="54" width="320" height="456" fill="var(--color-primary)" />
        <circle cx="210" cy="225" r="112" fill="currentColor" opacity=".1" />
        <circle cx="210" cy="225" r="78" fill="currentColor" opacity=".12" />
        <path d="M243 259a48 48 0 1 1-13-79 38 38 0 1 0 13 79Z" fill="var(--color-accent-light)" />
        <g class="twinkle" fill="var(--color-accent-light)">
            <circle cx="118" cy="210" r="2" /><circle cx="300" cy="180" r="2.4" /><circle cx="322" cy="262" r="1.8" /><circle cx="96" cy="278" r="2.4" /><circle cx="146" cy="308" r="1.6" /><circle cx="278" cy="306" r="2" />
        </g>
        <path d="M0 520v-92h64v-46c0-26 20-38 32-54 12 16 32 28 32 54v46h34c0-42 30-56 48-82 18 26 48 40 48 82h34v-46c0-26 20-38 32-54 12 16 32 28 32 54v46h64v92Z" fill="var(--color-primary-deep)" />
    </svg>
@endif
