{{-- With something in the "aside" slot, such as a search, the banner is lower and its heading smaller. --}}
@props(['title', 'icon' => 'heart'])

<section class="relative isolate overflow-hidden bg-primary-dark text-surface">
    <x-pattern class="absolute inset-0 -z-10 size-full text-accent/12" />
    @isset($aside)
        <div class="mx-auto grid max-w-6xl items-center gap-x-10 gap-y-6 px-5 py-10 md:grid-cols-2 lg:py-12">
            <div>
                <h1 class="rise font-display text-3xl leading-tight font-semibold tracking-tight sm:text-4xl">{{ $title }}</h1>
                <div class="rise rise-late mt-2 leading-relaxed text-surface/85">{{ $slot }}</div>
            </div>
            {{ $aside }}
        </div>
    @else
        <div class="mx-auto grid max-w-6xl items-end gap-10 px-5 pt-14 md:grid-cols-[1fr_auto] md:pt-20">
            <div class="pb-14 md:pb-24">
                <h1 class="rise max-w-3xl font-display text-4xl leading-[1.08] font-semibold tracking-tight sm:text-6xl">{{ $title }}</h1>
                <div class="rise rise-late mt-6 max-w-xl text-lg leading-relaxed text-surface/85">{{ $slot }}</div>
            </div>
            <div class="arch hidden h-72 w-56 bg-accent p-[3px] pb-0 md:block" aria-hidden="true">
                <div class="arch grid size-full place-items-center bg-primary-deep pt-14">
                    <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-20 text-accent-light [stroke-width:1]" />
                </div>
            </div>
        </div>
    @endisset
    <div class="h-1 bg-accent"></div>
</section>
