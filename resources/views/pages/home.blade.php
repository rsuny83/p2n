<x-public-layout title="Muslim Marriage and Matrimony" description="A private, respectful place for Muslims who are serious about marriage. Create a profile, find compatible matches and talk only when interest is mutual.">
    <section class="relative isolate overflow-x-clip bg-primary-dark text-surface">
        @if ($brand->show_banner_photos)
            <x-banner-photos />
        @else
            <x-pattern class="absolute inset-0 -z-10 size-full text-accent/10" />
        @endif
        <div class="mx-auto grid max-w-6xl items-end gap-x-10 gap-y-12 px-5 pt-14 pb-20 lg:grid-cols-[1fr_1.05fr] lg:pt-16">
            <div class="lg:pb-20">
                <h1 class="display-title rise">{{ $brand->tagline }}</h1>
                <p class="rise rise-late mt-7 max-w-xl text-xl leading-relaxed text-surface/85">For practising Muslims who are ready for nikah. Your photos stay under your control, and nobody can message you unless you both agree.</p>
                <div class="rise rise-late mt-9 flex flex-wrap gap-4">
                    <x-button-link :href="route('register')">Create your profile</x-button-link>
                    <x-button-link href="#mutual-interest" variant="outline">See how it works</x-button-link>
                </div>
            </div>
            <x-hero-scene class="mx-auto w-full max-w-lg lg:max-w-none" />
        </div>
    </section>

    <div class="relative z-10 mx-auto -mt-20 max-w-6xl px-5"><x-quick-search /></div>

    <div class="mx-auto max-w-6xl px-5 pt-8"><x-stats-bar class="border-b border-accent/50" /></div>

    <section id="mutual-interest" class="mx-auto max-w-6xl scroll-mt-20 px-5 pt-24 pb-24 lg:pt-32 lg:pb-44">
        <div class="mb-14 grid gap-5 lg:grid-cols-2 lg:items-end">
            <h2 class="section-title text-primary">Nobody can message you until you say yes</h2>
            <p class="max-w-lg text-lg lg:justify-self-end">Every conversation starts with mutual interest. That keeps your inbox calm and your search serious.</p>
        </div>
        <x-interest-flow />
    </section>

    <section class="bg-surface-alt py-24 lg:py-32">
        <div class="mx-auto max-w-6xl px-5 pb-10"><x-privacy-demo /></div>
    </section>

    <section class="relative isolate overflow-hidden bg-primary-dark py-24 text-surface lg:py-32">
        <x-pattern class="absolute inset-0 -z-10 size-full text-accent/10" />
        <div class="mx-auto max-w-6xl px-5"><x-match-demo /></div>
    </section>

    <section class="mx-auto max-w-6xl px-5 py-24 lg:py-32">
        <div class="grid gap-x-16 gap-y-12 lg:grid-cols-[1.35fr_1fr]">
            <div class="relative isolate overflow-hidden rounded-card bg-primary p-8 text-surface sm:p-12 lg:row-span-2">
                <x-pattern class="absolute inset-0 -z-10 size-full text-accent/15" />
                <x-heroicon-o-shield-check class="size-14 text-accent-light [stroke-width:1.1]" />
                <h2 class="section-title mt-16 max-w-md lg:mt-28">A real person reads every profile</h2>
                <p class="mt-5 max-w-md text-lg leading-relaxed text-surface/85">Our team checks each new profile and photo before other members see it.</p>
            </div>
            @foreach ([
                ['hand-raised', 'Your report reaches someone', 'Block a member in one step. If you report them, our team looks into it.'],
                ['users', 'We introduce people too', 'As well as your scored matches, our team can suggest someone they think would suit you.'],
            ] as [$icon, $heading, $text])
                <article class="grid grid-cols-[auto_1fr] gap-x-6 self-center">
                    <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-10 text-accent-dark [stroke-width:1.2]" />
                    <div>
                        <h3 class="text-3xl font-semibold text-primary">{{ $heading }}</h3>
                        <p class="mt-3 text-lg leading-relaxed">{{ $text }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <x-manners />

    <section class="mx-auto grid max-w-6xl items-center gap-12 px-5 py-24 md:grid-cols-[auto_1fr] lg:gap-20 lg:py-32">
        <x-arch class="mx-auto h-88 w-68">
            <div class="grid size-full place-items-center bg-panel pt-16 text-primary"><x-heroicon-o-qr-code class="size-36 [stroke-width:.9]" /></div>
        </x-arch>
        <div>
            <h2 class="section-title text-primary">Introduced by your mosque</h2>
            <p class="mt-5 max-w-xl text-lg leading-relaxed">Each partner mosque receives its own QR code and registration link. Families can scan it after prayers and join through a community they already trust.</p>
            <a href="{{ route('contact', ['topic' => 'mosque']) }}" class="link-underline mt-6 inline-block text-primary">Ask about a mosque partnership</a>
        </div>
    </section>

    <section class="mx-auto grid max-w-6xl gap-12 px-5 pb-24 lg:grid-cols-[1fr_1.6fr] lg:pb-32">
        <div>
            <h2 class="section-title text-primary">Before you join</h2>
            <a href="{{ route('faqs') }}" class="link-underline mt-5 inline-block text-primary">Read all questions</a>
        </div>
        <div>
            @foreach ([
                'Can anyone see my profile?' => 'No. Profiles are for logged-in members, and only after our team has reviewed them.',
                'Can I hide my photos?' => 'Yes. You decide who sees your pictures.',
                'Who can message me?' => 'Only a member whose interest you have accepted, or who has accepted yours.',
            ] as $question => $answer)
                <x-faq-item :question="$question">{{ $answer }}</x-faq-item>
            @endforeach
        </div>
    </section>

    <x-closing-call />
</x-public-layout>
