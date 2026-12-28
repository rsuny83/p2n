@props(['person' => 'bride'])

{{-- Faceless illustration used wherever a member photo is explained. --}}
<svg {{ $attributes->class('size-full') }} viewBox="0 0 300 390" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
    <rect width="300" height="390" class="fill-surface-alt" />
    <circle cx="150" cy="190" r="132" class="fill-panel" />
    @if ($person === 'bride')
        <path d="M14 390c4-88 54-126 136-126s132 38 136 126Z" class="fill-primary-dark" />
        <path d="M150 74c-60 0-86 46-84 102 1 46-14 78-34 106 36 32 76 44 118 44s82-12 118-44c-20-28-35-60-34-106 2-56-24-102-84-102Z" class="fill-primary" />
        <path d="M150 110c-34 0-49 26-49 58 0 40 25 71 49 71s49-31 49-71c0-32-15-58-49-58Z" class="fill-accent-light" />
        <path d="M101 196c12 50 62 62 112 92M70 246c38 44 84 56 126 48M92 128c12-26 34-36 58-36" class="fill-none stroke-accent/60" stroke-width="3" stroke-linecap="round" />
    @else
        <path d="M14 390c4-84 52-122 136-122s132 38 136 122Z" class="fill-primary" />
        <path d="M124 214h52v52c-8 16-44 16-52 0Z" class="fill-accent" />
        <path d="M150 98c-36 0-51 28-51 62 0 42 26 76 51 76s51-34 51-76c0-34-15-62-51-62Z" class="fill-accent-light" />
        <path d="M98 166c1 54 26 84 52 84s51-30 52-84c-7 22-18 30-28 32-14-9-34-9-48 0-10-2-21-10-28-32Z" class="fill-ink" />
        <path d="M94 138c-2-46 26-66 56-66s58 20 56 66c-34-14-78-14-112 0Z" class="fill-primary-dark" />
        <path d="M95 130c34-13 76-13 110 0" class="fill-none stroke-accent" stroke-width="4" />
        <path d="m122 262 28 34 28-34M150 296v94" class="fill-none stroke-accent-light" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
    @endif
</svg>
