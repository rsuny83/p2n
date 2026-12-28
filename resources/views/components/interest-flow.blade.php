{{-- Three small product previews that show how a conversation opens. --}}
@php $screen = 'lift flex h-80 flex-col justify-end overflow-hidden rounded-card border border-line bg-panel p-5 shadow-xl shadow-primary-deep/10'; @endphp
<ol {{ $attributes->class('-mx-5 flex snap-x snap-mandatory gap-5 overflow-x-auto px-5 pb-8 md:mx-0 md:grid md:grid-cols-3 md:gap-8 md:overflow-visible md:px-0') }}>
    <li class="w-[78%] shrink-0 snap-center md:w-auto">
        <div class="{{ $screen }}" aria-hidden="true">
            <x-arch class="mx-auto h-40 w-31"><x-portrait person="groom" /></x-arch>
            <p class="mt-3 text-center text-sm"><strong class="block font-display text-lg text-primary">Teacher, 31</strong>Birmingham</p>
            <span class="mt-3 flex items-center justify-center gap-2 rounded-control bg-primary py-2.5 text-sm font-semibold text-surface"><x-heroicon-s-heart class="size-4 text-accent-light" /> Send interest</span>
        </div>
        <h3 class="mt-6 text-2xl font-semibold text-primary">You send an interest</h3>
        <p class="mt-2">A quiet signal, with no message attached.</p>
    </li>
    <li class="w-[78%] shrink-0 snap-center md:w-auto md:translate-y-10">
        <div class="{{ $screen }} justify-center" aria-hidden="true">
            <x-heroicon-o-bell-alert class="mx-auto size-12 text-accent-dark" />
            <p class="mt-5 text-center font-display text-xl font-semibold text-primary">Someone is interested in you</p>
            <p class="mt-1 text-center text-sm">Read their profile before you decide.</p>
            <div class="mt-6 grid grid-cols-2 gap-3 text-center text-sm font-semibold">
                <span class="rounded-control border border-ink/25 py-2.5">Decline</span>
                <span class="rounded-control bg-accent py-2.5 text-primary-deep">Accept</span>
            </div>
        </div>
        <h3 class="mt-6 text-2xl font-semibold text-primary">They take their time</h3>
        <p class="mt-2">They can accept, or decline without explaining.</p>
    </li>
    <li class="w-[78%] shrink-0 snap-center md:w-auto md:translate-y-20">
        <div class="{{ $screen }} gap-3 text-sm" aria-hidden="true">
            <p class="mx-auto mb-auto flex items-center gap-2 rounded-control bg-surface-alt px-4 py-1.5 font-medium"><x-heroicon-s-lock-closed class="size-3.5" /> Private conversation</p>
            <p class="max-w-[85%] rounded-card rounded-bl-sm bg-surface-alt px-4 py-3">Assalamu alaikum. Thank you for accepting.</p>
            <p class="ms-auto max-w-[85%] rounded-card rounded-br-sm bg-primary px-4 py-3 text-surface">Wa alaikum assalam. I liked what you wrote about family.</p>
            <p class="max-w-[85%] rounded-card rounded-bl-sm bg-surface-alt px-4 py-3">Shall we talk about what matters to us?</p>
        </div>
        <h3 class="mt-6 text-2xl font-semibold text-primary">You both can talk</h3>
        <p class="mt-2">The conversation opens for the two of you only.</p>
    </li>
</ol>
