<x-public-layout title="Membership" description="One simple membership with everything you need to search, connect and message.">
    <x-page-hero title="One membership, everything included" icon="sparkles">No tiers to compare and no paid extras.</x-page-hero>
    <section class="mx-auto max-w-6xl px-5 py-24 lg:py-32">
        <div class="grid overflow-hidden rounded-card border border-ink/15 shadow-2xl shadow-primary-deep/10 lg:grid-cols-[1fr_1.4fr]">
            <div class="relative isolate flex flex-col justify-between gap-10 bg-primary p-8 text-surface sm:p-12">
                <x-pattern class="absolute inset-0 -z-10 size-full text-accent/15" />
                <div>
                    <h2 class="text-4xl font-semibold">Full membership</h2>
                    {{-- Price is awaiting client confirmation. --}}
                    <p class="mt-5 text-lg text-surface/85">The price will be announced before launch. It will be shown here in full, with the renewal and refund terms, before you pay anything.</p>
                </div>
                <x-button-link :href="route('register')">Create your profile</x-button-link>
            </div>
            <dl class="grid gap-x-10 bg-panel p-8 sm:grid-cols-2 sm:p-12">
                @foreach ([
                    ['adjustments-horizontal', 'Every search filter', 'Age, location, practice, education and more.'],
                    ['sparkles', 'Suggested matches', 'Scored on your preferences, with help from our team.'],
                    ['heart', 'Interests', 'Send them, receive them, answer in your own time.'],
                    ['chat-bubble-left-right', 'Private messages', 'Open once interest is mutual.'],
                    ['eye-slash', 'Photo privacy', 'You choose who sees your pictures.'],
                    ['hand-raised', 'Block and report', 'One step to stop contact.'],
                ] as [$icon, $feature, $detail])
                    <div class="border-b border-line py-6">
                        <dt class="flex items-center gap-3 text-lg font-semibold text-primary"><x-dynamic-component :component="'heroicon-o-'.$icon" class="size-6 shrink-0 text-accent-dark" />{{ $feature }}</dt>
                        <dd class="mt-2">{{ $detail }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>
</x-public-layout>
