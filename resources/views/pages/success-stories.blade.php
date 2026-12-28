<x-public-layout title="Success Stories" description="Stories from couples who met through our service.">
    <x-page-hero title="Stories from our couples" icon="book-open">We only publish real stories, with the couple's permission.</x-page-hero>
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
</x-public-layout>
