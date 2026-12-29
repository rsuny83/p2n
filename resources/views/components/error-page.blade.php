{{-- Stands on its own, because the database or the settings can be the very thing that failed. --}}
@props(['code', 'title', 'button' => 'Go to the home page', 'href' => '/'])
@php
    try {
        $brand = app(App\Settings\BrandSettings::class);
        $head = view('partials.brand-head', ['brand' => $brand])->render();
        [$name, $logo] = [$brand->site_name, $brand->logoUrl()];
    } catch (Throwable) {
        [$head, $name, $logo] = ['', config('app.name'), asset('images/logo-mark.png')];
    }
@endphp
<!DOCTYPE html>
<html lang="en-GB">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ $title }} | {{ $name }}</title>
        {!! $head !!}
        @vite('resources/css/app.css')
    </head>
    <body class="relative isolate grid min-h-screen place-items-center overflow-hidden bg-primary-dark p-5 font-sans text-surface antialiased">
        <x-pattern class="absolute inset-0 -z-10 size-full text-accent/12" />
        <main class="grid max-w-xl justify-items-center py-10 text-center">
            <div class="arch h-60 w-46 bg-accent p-[3px] pb-0" aria-hidden="true">
                <div class="arch grid size-full content-center justify-items-center gap-4 bg-surface pt-10">
                    <img src="{{ $logo }}" alt="" class="h-14 w-auto">
                    <span class="font-display text-4xl font-semibold text-primary">{{ $code }}</span>
                </div>
            </div>
            <h1 class="mt-9 font-display text-4xl leading-tight font-semibold sm:text-5xl">{{ $title }}</h1>
            <div class="mt-4 text-lg leading-relaxed text-surface/85">{{ $slot }}</div>
            <x-button-link :href="$href" class="mt-8">{{ $button }}</x-button-link>
        </main>
    </body>
</html>
