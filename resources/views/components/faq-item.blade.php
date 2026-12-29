@props(['question'])

<details class="group border-b border-line last:border-b-0">
    <summary class="flex list-none items-start justify-between gap-4 py-3.5 font-semibold text-primary transition hover:text-accent-dark">
        {{ $question }}
        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-accent/15 text-accent-dark transition group-open:rotate-45 group-open:bg-primary group-open:text-surface">
            <x-heroicon-o-plus class="size-3.5 [stroke-width:2.5]" />
        </span>
    </summary>
    <p class="pb-4 leading-relaxed text-ink/80">{{ $slot }}</p>
</details>
