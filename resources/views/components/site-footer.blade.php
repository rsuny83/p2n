@php
    $columns = [
        'Explore' => [
            ['How It Works', route('how-it-works')],
            ['Search Profiles', route('search')],
            ['Membership', route('pricing')],
            ['Success Stories', route('success-stories')],
        ],
        'Help & support' => [
            ['About us', route('about')],
            ['Contact us', route('contact')],
            ['FAQs', route('faqs')],
            ['Feedback', route('contact', ['topic' => 'feedback'])],
            ['Report a concern', route('contact', ['topic' => 'safety'])],
        ],
    ];
@endphp

<footer class="relative isolate overflow-hidden bg-primary-deep text-surface/85">
    <x-pattern class="absolute inset-0 -z-10 size-full text-accent/8" />

    <div class="border-b border-surface/15">
        <div class="mx-auto flex max-w-6xl flex-col gap-6 px-5 py-10 md:flex-row md:items-center md:justify-between">
            <p class="font-display text-3xl font-semibold text-surface">Need a hand? Talk to us.</p>
            <div class="flex flex-wrap gap-3 font-semibold">
                @if ($brand->phone)
                    <a href="{{ $brand->phoneLink() }}" class="flex items-center gap-2.5 rounded-control border border-accent/60 px-6 py-3 text-surface transition hover:bg-surface/10"><x-heroicon-o-phone class="size-5 text-accent-light" />{{ $brand->phone }}</a>
                @endif
                <a href="{{ route('contact') }}" class="flex items-center gap-2.5 rounded-control bg-accent px-6 py-3 text-primary-deep transition hover:bg-accent-light"><x-heroicon-o-envelope class="size-5" />Send a message</a>
            </div>
        </div>
    </div>

    <div class="mx-auto grid max-w-6xl gap-12 px-5 py-16 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1.3fr]">
        <div>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-4">
                <span class="arch grid h-22 w-18 place-items-center bg-surface px-1.5 pt-5"><img src="{{ $brand->logoUrl() }}" alt="" width="56" height="52" loading="lazy" class="h-auto w-full"></span>
                <span class="font-display text-3xl font-semibold text-surface">{{ $brand->site_name }}</span>
            </a>
            <p class="mt-5 text-lg text-accent-light">{{ $brand->tagline }}</p>
            @if ($brand->footer_text)
                <p class="mt-3 max-w-xs leading-relaxed">{{ $brand->footer_text }}</p>
            @endif
        </div>

        @foreach ($columns as $heading => $links)
            <nav aria-label="{{ $heading }}">
                <h2 class="text-xl font-semibold text-surface">{{ $heading }}</h2>
                <ul class="mt-5 grid gap-3">
                    @foreach ($links as [$label, $url])
                        <li><a href="{{ $url }}" class="transition hover:text-accent-light hover:underline">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endforeach

        <div>
            <h2 class="text-xl font-semibold text-surface">Get in touch</h2>
            <ul class="mt-5 grid gap-4">
                @if ($brand->address)
                    <li class="flex gap-3"><x-heroicon-o-map-pin class="mt-0.5 size-5 shrink-0 text-accent-light" /><address class="whitespace-pre-line not-italic">{{ $brand->address }}</address></li>
                @endif
                @if ($brand->phone)
                    <li class="flex gap-3"><x-heroicon-o-phone class="mt-0.5 size-5 shrink-0 text-accent-light" /><a href="{{ $brand->phoneLink() }}" class="hover:underline">{{ $brand->phone }}</a></li>
                @endif
                @if ($brand->contact_email)
                    <li class="flex gap-3"><x-heroicon-o-envelope class="mt-0.5 size-5 shrink-0 text-accent-light" /><a href="mailto:{{ $brand->contact_email }}" class="min-w-0 break-words hover:underline">{{ $brand->contact_email }}</a></li>
                @endif
                @unless ($brand->address || $brand->phone || $brand->contact_email)
                    <li>Use the <a href="{{ route('contact') }}" class="link-underline text-surface">contact form</a> and our team will read your message.</li>
                @endunless
            </ul>
            @if ($brand->socialLinks())
                <h2 class="mt-8 text-xl font-semibold text-surface">Follow us</h2>
                <x-social-links class="mt-4" />
            @endif
        </div>
    </div>

    <div class="border-t border-surface/15">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-8 gap-y-3 px-5 py-6 text-sm">
            <p>&copy; {{ date('Y') }} {{ $brand->site_name }}. For adults aged 18 and over.</p>
            <p>Designed by <a href="https://cheapwebsitedesigner.co.uk" target="_blank" rel="noopener" class="font-semibold text-accent-light hover:underline">CWD</a></p>
            <nav aria-label="Legal" class="flex gap-6">
                <a href="{{ route('terms') }}" class="hover:underline">Terms</a>
                <a href="{{ route('privacy') }}" class="hover:underline">Privacy</a>
            </nav>
        </div>
    </div>
</footer>
