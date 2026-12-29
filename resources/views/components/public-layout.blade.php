@props(['title', 'description', 'noindex' => false])

@php
    $links = [
        'about' => 'About',
        'how-it-works' => 'How It Works',
        'pricing' => 'Membership',
        'search' => 'Search Profiles',
        'success-stories' => 'Success Stories',
        'faqs' => 'FAQs',
        'contact' => 'Contact',
    ];
@endphp

<!DOCTYPE html>
<html lang="en-GB" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} | {{ $brand->site_name }}</title>
        <meta name="description" content="{{ $description }}">
        <meta property="og:title" content="{{ $title }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $brand->site_name }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:locale" content="en_GB">
        <meta property="og:image" content="{{ $brand->shareImageUrl() }}">
        <meta name="twitter:card" content="summary_large_image">
        <link rel="canonical" href="{{ url()->current() }}">
        @if ($noindex || ! app(App\Settings\SiteSettings::class)->allow_search_engines)
            <meta name="robots" content="noindex">
        @endif
        @if (request()->routeIs('home'))
            <script type="application/ld+json">{!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => $brand->site_name,
                'url' => route('home'),
                'logo' => $brand->logoUrl(),
                'slogan' => $brand->tagline,
                'sameAs' => array_values($brand->socialLinks()),
            ], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) !!}</script>
        @endif
        @include('partials.brand-head')
        @vite(['resources/css/app.css', 'resources/js/site.js'])
    </head>
    <body class="bg-surface font-sans text-ink antialiased">
        <a href="#content" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-accent focus:p-3">Skip to content</a>

        <x-top-bar />

        <header data-site-header class="site-header sticky top-0 z-30 border-b border-line bg-surface/90 backdrop-blur-lg">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-2 transition-[padding] sm:gap-6 sm:px-5">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2 text-primary-dark sm:gap-3">
                    <img src="{{ $brand->logoUrl() }}" alt="" width="56" height="52" class="h-11 w-auto sm:h-13">
                    <span class="font-display text-xl font-bold sm:text-2xl">{{ $brand->site_name }}</span>
                </a>

                <nav aria-label="Main" class="hidden items-center gap-7 font-medium lg:flex">
                    @foreach (Arr::only($links, ['how-it-works', 'search', 'pricing', 'success-stories', 'about']) as $name => $label)
                        <a href="{{ route($name) }}" @if (request()->routeIs($name)) aria-current="page" @endif
                            class="header-link">{{ $label }}</a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-3 font-semibold sm:gap-5">
                    @auth
                        <x-user-menu />
                    @else
                        <a href="{{ route('login') }}" class="hidden whitespace-nowrap text-primary hover:underline sm:block">Log in</a>
                        <a href="{{ route('register') }}" class="rounded-control bg-primary px-5 py-2 text-surface transition hover:bg-primary-dark sm:px-6 sm:py-2.5">Join</a>
                    @endauth
                    <button type="button" popovertarget="site-menu" aria-label="Open menu" class="text-primary lg:hidden"><x-heroicon-o-bars-3 class="size-8" /></button>
                </div>
            </div>
        </header>

        <nav id="site-menu" popover aria-label="Mobile" class="fixed inset-0 m-0 size-full max-h-none max-w-none content-start overflow-y-auto bg-primary-dark p-5 text-surface open:grid">
            <button type="button" popovertarget="site-menu" popovertargetaction="hide" aria-label="Close menu" class="justify-self-end"><x-heroicon-o-x-mark class="size-9" /></button>
            @foreach ($links as $name => $label)
                <a href="{{ route($name) }}" class="border-b border-surface/15 py-4 font-display text-2xl font-semibold">{{ $label }}</a>
            @endforeach
            @auth
                <a href="{{ route('dashboard') }}" class="py-5 font-semibold text-accent-light">Go to your dashboard</a>
            @else
                <a href="{{ route('login') }}" class="py-5 font-semibold text-accent-light">Already a member? Log in</a>
            @endauth
            <x-social-links />
        </nav>

        <main id="content">{{ $slot }}</main>

        <x-site-footer />
    </body>
</html>
