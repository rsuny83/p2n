@php
    $memberships = app(App\Services\Memberships::class);
    $settings = app(App\Settings\MembershipSettings::class);
@endphp
<x-public-layout title="Membership" description="One simple membership with everything you need to search, connect and message.">
    <x-page-hero :title="$settings->page_title" icon="sparkles">{{ $settings->page_intro }}</x-page-hero>

    <section class="mx-auto max-w-6xl px-5 py-20 lg:py-28">
        @unless ($settings->is_required)
            <p class="mx-auto mb-10 max-w-2xl rounded-control bg-surface-alt p-4 text-center">Payments are not open yet. Until then every feature is free.</p>
        @endunless
        <ul class="plans">
            @foreach ($memberships->offers() as $offer)
                <li data-reveal @if ($offer['isBest']) data-best @endif class="plan">
                    @if ($offer['isBest'])
                        <span class="absolute inset-0 -z-10 overflow-hidden rounded-card" aria-hidden="true"><x-pattern class="size-full text-accent/12" /></span>
                    @endif
                    @if ($offer['badge'] !== '')
                        <p class="plan-badge">{{ $offer['badge'] }}</p>
                    @endif
                    <div class="flex min-h-8 items-start justify-between gap-3">
                        <h2 class="plan-name">{{ $offer['label'] }}</h2>
                        @if ($offer['saving'] > 0)
                            <span class="plan-saving">Save {{ $offer['saving'] }}%</span>
                        @endif
                    </div>
                    <p class="mt-2 leading-relaxed opacity-80 md:min-h-13">{{ $offer['tagline'] }}</p>
                    <p class="plan-price mt-6">{{ $offer['price'] }}</p>
                    <p class="mt-3 md:min-h-12"><span class="block">every {{ $offer['period'] }}</span>@if ($offer['perMonth'])<span class="block text-sm opacity-80">That is {{ $offer['perMonth'] }} a month</span>@endif</p>
                    <a href="{{ route(auth()->check() ? 'membership.show' : 'register') }}" class="lift mt-6 {{ $offer['isBest'] ? 'btn-accent' : 'btn-primary' }}">{{ auth()->check() ? 'Choose '.$offer['label'] : $settings->guest_button }}</a>
                    @if ($offer['features'] !== [])
                        <ul class="plan-features">
                            @foreach ($offer['features'] as $feature)
                                <li><x-heroicon-o-check-circle aria-hidden="true" />{{ $feature }}</li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($settings->page_note !== '')
            <p class="mx-auto mt-10 max-w-4xl text-center leading-relaxed text-ink/75">{{ $settings->page_note }}</p>
        @endif
        @if ($settings->is_required && $settings->mosque_discount > 0)
            <p class="mx-auto mt-6 flex max-w-2xl items-center justify-center gap-3 rounded-control bg-surface-alt p-4 font-medium"><x-heroicon-o-building-library class="size-6 shrink-0 text-accent-dark" />Joining with the QR code of a partner mosque? Your first payment is {{ $settings->mosque_discount }}% lower.</p>
        @endif
    </section>

    <section class="bg-panel">
        <div class="mx-auto grid max-w-6xl gap-10 px-5 py-20 md:grid-cols-2 lg:py-28">
            @foreach (['Free for everyone' => $settings->free_features, 'With a membership' => $settings->full_features] as $heading => $features)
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
