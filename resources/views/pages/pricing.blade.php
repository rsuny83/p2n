@php
    $memberships = app(App\Services\Memberships::class);
    $settings = app(App\Settings\MembershipSettings::class);
@endphp
<x-public-layout title="Membership" description="One simple membership with everything you need to search, connect and message. Monthly, six months or yearly.">
    <x-page-hero title="One membership, everything included" icon="sparkles">The same features and the same price for everyone.</x-page-hero>

    <section class="mx-auto max-w-6xl px-5 py-20 lg:py-28">
        @unless ($settings->is_required)
            <p class="mx-auto mb-10 max-w-2xl rounded-control bg-surface-alt p-4 text-center">Payments are not open yet. Until then every feature is free.</p>
        @endunless
        <ul class="grid gap-6 md:grid-cols-3">
            @foreach ($memberships->offers() as $offer)
                <li data-reveal class="flex flex-col rounded-card border bg-panel p-8 shadow-box {{ $loop->last ? 'border-accent ring-1 ring-accent' : 'border-line' }}">
                    <div class="flex min-h-8 items-center justify-between gap-3">
                        <h2 class="text-2xl font-semibold text-primary">{{ $offer['label'] }}</h2>
                        @if ($offer['saving'] > 0)
                            <span class="rounded-full bg-accent/25 px-3 py-1 text-sm font-semibold">Save {{ $offer['saving'] }}%</span>
                        @endif
                    </div>
                    <p class="mt-6 font-display text-5xl font-semibold text-primary">{{ $offer['price'] }}</p>
                    <p class="mt-2">every {{ $offer['period'] }}</p>
                    <p class="mt-1 mb-8 min-h-6 text-ink/70">{{ $offer['perMonth'] ? $offer['perMonth'].' a month' : '' }}</p>
                    <a href="{{ route(auth()->check() ? 'membership.show' : 'register') }}" class="lift mt-auto {{ $loop->last ? 'btn-accent' : 'btn-primary' }}">{{ auth()->check() ? 'Choose' : 'Join for free first' }}</a>
                </li>
            @endforeach
        </ul>
        <p class="mt-8 text-center text-ink/75">Memberships renew by themselves until you cancel. You can cancel at any time in your account, and keep everything until the last day you paid for. Fees are generally not refunded, except where UK consumer law gives you the right to a refund, or in exceptional circumstances.</p>
        @if ($settings->is_required && $settings->mosque_discount > 0)
            <p class="mx-auto mt-6 flex max-w-2xl items-center justify-center gap-3 rounded-control bg-surface-alt p-4 font-medium"><x-heroicon-o-building-library class="size-6 shrink-0 text-accent-dark" />Joining with the QR code of a partner mosque? Your first payment is {{ $settings->mosque_discount }}% lower.</p>
        @endif
    </section>

    <section class="bg-panel">
        <div class="mx-auto grid max-w-6xl gap-10 px-5 py-20 md:grid-cols-2 lg:py-28">
            @foreach ([
                ['Free for everyone', [
                    'Your own profile, with photos you control',
                    'Browse members and filter by age and town',
                    'Send and receive interests, and see who said yes',
                    'Answer when somebody writes to you',
                    'Block and report in one step',
                ]],
                ['With a membership', [
                    'Start a private conversation once interest is mutual',
                    'Unlimited conversations with your mutual matches',
                    'All your matches, scored on what you both look for',
                    'Best matches first in the search',
                    'Filter by practice, education, family, background and more',
                ]],
            ] as [$heading, $features])
                <div>
                    <h2 class="section-title text-primary">{{ $heading }}</h2>
                    <ul class="mt-6">
                        @foreach ($features as $feature)
                            <li class="flex items-start gap-3 border-t border-line py-4 text-lg"><x-heroicon-o-check-circle class="mt-0.5 size-6 shrink-0 text-accent-dark" />{{ $feature }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>
</x-public-layout>
