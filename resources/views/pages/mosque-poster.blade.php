{{-- One A4 page to print and hang up in a mosque. --}}
<!DOCTYPE html>
<html lang="en-GB">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>Poster: {{ $mosque->name }}</title>
        @include('partials.brand-head')
        @vite(['resources/css/app.css', 'resources/js/site.js'])
    </head>
    <body class="bg-surface-alt font-sans text-ink antialiased print:bg-transparent">
        <div class="flex flex-wrap items-center justify-center gap-4 p-4 print:hidden">
            <button type="button" data-print class="lift btn-primary"><x-heroicon-o-printer class="size-5" />Print or save as PDF</button>
            <a href="{{ route('admin.mosques.index') }}" class="link-underline text-primary">Back to mosque partners</a>
            @unless ($mosque->is_active)
                <p role="status" class="notice">The link of this mosque is off. Switch it on before you hang up the poster.</p>
            @endunless
        </div>

        <div class="overflow-x-auto pb-8 print:overflow-visible print:pb-0">
            <main class="poster relative isolate mx-auto flex flex-col items-center justify-between overflow-hidden bg-primary-dark p-[14mm] text-center text-surface shadow-2xl print:shadow-none">
                <x-pattern class="absolute inset-0 -z-10 size-full text-accent/15" />
                <span class="absolute inset-[6mm] -z-10 rounded-card border border-accent/60"></span>

                <p class="flex items-center gap-[4mm]">
                    <span class="rounded-control bg-surface p-[2mm]"><img src="{{ $brand->logoUrl() }}" alt="" class="h-[15mm] w-auto"></span>
                    <span class="font-display text-[9mm] leading-none font-semibold">{{ $brand->site_name }}</span>
                </p>

                <div>
                    <p class="mx-auto max-w-[160mm] text-[6mm] leading-tight font-semibold text-balance text-accent-light">{{ $mosque->name }} invites you</p>
                    <h1 class="mx-auto mt-[3mm] max-w-[165mm] font-display text-[14.5mm] leading-[1.08] font-semibold text-balance">{{ $brand->tagline }}</h1>
                </div>

                <div class="arch h-[116mm] w-[95mm] bg-accent p-[1.2mm]">
                    <div class="arch flex size-full flex-col items-center justify-end bg-surface pb-[7mm]">
                        <x-star class="mb-[3mm] size-[9mm] text-accent" />
                        <img src="{{ route('admin.mosques.qr-code', [$mosque, 'svg']) }}" alt="QR code to join {{ $brand->site_name }}" class="size-[71mm]">
                    </div>
                </div>

                <div>
                    @if ($discount > 0)
                        <p class="mb-[4mm] inline-block rounded-full bg-accent px-[7mm] py-[2mm] text-[5.4mm] font-semibold text-primary-deep">{{ $discount }}% off your first membership</p>
                    @endif
                    <p class="text-[6mm] font-semibold">Scan with your phone camera to join</p>
                    <p class="mt-[2mm] text-[4.4mm] break-all text-accent-light">{{ Str::after($mosque->joinUrl(), '://') }}</p>
                </div>

                <ul class="grid grid-cols-3 gap-[6mm] text-[3.9mm] leading-snug">
                    @foreach ([
                        ['clipboard-document-check', 'Our team reviews every profile'],
                        ['eye-slash', 'You decide who sees your photos'],
                        ['chat-bubble-left-right', 'Messages open only when interest is mutual'],
                    ] as [$icon, $text])
                        <li class="flex flex-col items-center gap-[2mm]">
                            <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-[9mm] text-accent" />
                            {{ $text }}
                        </li>
                    @endforeach
                </ul>
            </main>
        </div>
    </body>
</html>
