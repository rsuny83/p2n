@php($stories = App\Models\SuccessStory::where('is_published', true)->latest('id')->get())
<x-public-layout title="Success Stories" description="Stories from Muslim couples who met through {{ $brand->site_name }}, told with their permission.">
    <x-page-hero title="Stories from our couples" icon="book-open">We only publish real stories, with the couple's permission.</x-page-hero>
    @if ($stories->isEmpty())
        <section class="mx-auto max-w-6xl px-5 py-24 text-center lg:py-32">
            <div class="mx-auto grid max-w-2xl grid-cols-[1fr_1.35fr_1fr] items-end gap-3 sm:gap-8" aria-hidden="true">
                @foreach (range(1, 3) as $frame)
                    <x-arch class="aspect-[10/13] w-full"><div class="grid size-full place-items-center bg-panel pt-8"><x-star class="size-8 text-accent sm:size-12" /></div></x-arch>
                @endforeach
            </div>
            <h2 class="section-title mx-auto mt-14 max-w-2xl text-primary">The first stories are still being written</h2>
            <p class="mx-auto mt-5 max-w-lg text-lg">These frames are waiting for our first couples. If you met your spouse here, we would love to hear from you.</p>
            <x-button-link :href="route('contact', ['topic' => 'story'])" variant="primary" class="mt-9">Share your story</x-button-link>
        </section>
    @else
        <section class="mx-auto grid max-w-6xl gap-16 px-5 py-20 lg:gap-24 lg:py-28">
            @foreach ($stories as $story)
                <article class="grid items-center gap-8 md:gap-14 {{ $loop->even ? 'md:grid-cols-[1fr_17rem]' : 'md:grid-cols-[17rem_1fr]' }}">
                    <x-arch class="mx-auto aspect-[10/13] w-60 md:w-full {{ $loop->even ? 'md:order-last' : '' }}">
                        @if ($story->photo)
                            <img src="{{ $story->photoUrl() }}" alt="{{ $story->couple }}" loading="lazy" class="size-full object-cover">
                        @else
                            <div class="grid size-full place-items-center bg-panel pt-8" aria-hidden="true"><x-star class="size-16 text-accent" /></div>
                        @endif
                    </x-arch>
                    <div>
                        <h2 class="section-title text-primary">{{ $story->couple }}</h2>
                        @if ($story->city)
                            <p class="mt-1 text-ink/70">{{ $story->city }}</p>
                        @endif
                        <p class="mt-5 text-lg leading-relaxed whitespace-pre-line">{{ $story->story }}</p>
                    </div>
                </article>
            @endforeach
            <div class="text-center">
                <h2 class="section-title text-primary">Did you meet here too?</h2>
                <x-button-link :href="route('contact', ['topic' => 'story'])" variant="primary" class="mt-6">Share your story</x-button-link>
            </div>
        </section>
    @endif
</x-public-layout>
