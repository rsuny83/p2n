@props(['variant' => 'accent'])

<a {{ $attributes->class([
    'lift inline-flex items-center justify-center rounded-control px-7 py-3 font-semibold focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent',
    'bg-accent text-primary-deep hover:bg-accent-light' => $variant === 'accent',
    'bg-primary text-surface hover:bg-primary-dark' => $variant === 'primary',
    'border border-accent-light/60 text-surface hover:bg-surface/10' => $variant === 'outline',
]) }}>{{ $slot }}</a>
