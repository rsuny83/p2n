@props(['question'])

<details class="group border-b border-line py-5">
    <summary class="flex list-none items-center justify-between gap-6 font-display text-xl font-semibold text-primary sm:text-2xl">
        {{ $question }}
        <x-heroicon-o-plus class="size-6 shrink-0 text-accent-dark transition group-open:rotate-45" />
    </summary>
    <p class="mt-3 text-lg leading-relaxed">{{ $slot }}</p>
</details>
