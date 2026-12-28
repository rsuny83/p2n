<x-public-layout title="About Us" description="Why we built a private, marriage-focused introduction service for Muslims.">
    <x-page-hero title="Built for marriage, and nothing else" icon="heart">Finding a spouse deserves more care than swiping through photos.</x-page-hero>

    <section class="mx-auto max-w-6xl px-5 py-24 lg:py-32">
        <p class="max-w-4xl font-display text-3xl leading-snug font-medium text-primary sm:text-4xl">Marriage is a serious commitment, so the search for a spouse should be honest and respectful from the first introduction.</p>
        <div class="mt-16 grid overflow-hidden rounded-card border border-line md:grid-cols-2">
            <div class="bg-primary p-8 text-surface sm:p-12">
                <h2 class="text-3xl font-semibold">What you will find here</h2>
                <ul class="mt-6 grid gap-4 text-lg">
                    @foreach (['Profiles about faith, character, family and plans', 'Photos shared only as you choose', 'Conversations that begin with mutual interest', 'A team that reads profiles and reports'] as $item)
                        <li class="flex gap-3"><x-heroicon-s-check class="mt-1 size-5 shrink-0 text-accent-light" />{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="bg-panel p-8 sm:p-12">
                <h2 class="text-3xl font-semibold text-primary">What you will not find</h2>
                <ul class="mt-6 grid gap-4 text-lg">
                    @foreach (['Swiping on faces', 'Messages from strangers', 'Profiles open to the public', 'Casual dating'] as $item)
                        <li class="flex gap-3"><x-heroicon-s-x-mark class="mt-1 size-5 shrink-0 text-accent-dark" />{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <x-manners />

    <section class="mx-auto grid max-w-6xl items-center gap-12 px-5 py-24 md:grid-cols-[1fr_auto] lg:gap-20 lg:py-32">
        <div>
            <h2 class="section-title text-primary">Working with mosques</h2>
            <p class="mt-5 max-w-xl text-lg leading-relaxed">Mosques already help many families with introductions. Partner mosques receive their own registration link and QR code to share with their community.</p>
            <a class="link-underline mt-6 inline-block text-primary" href="{{ route('contact', ['topic' => 'mosque']) }}">Ask about a partnership</a>
        </div>
        <x-arch class="mx-auto h-88 w-68"><div class="grid size-full place-items-center bg-panel pt-16 text-primary"><x-heroicon-o-building-library class="size-32 [stroke-width:.9]" /></div></x-arch>
    </section>

    <x-closing-call />
</x-public-layout>
