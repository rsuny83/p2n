{{-- One leaflet, poster or picture. Every size inside is in em, so that the formats only differ in their own size. --}}
@php
    $isTall = $format !== App\Enums\LeafletFormat::Post;
    $name = Str::slug($brand->site_name.' '.$format->label().' '.$mosque?->name);
@endphp
<!DOCTYPE html>
<html lang="en-GB">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ $name }}</title>
        @include('partials.brand-head')
        {{-- Every value is validated against a strict format before it is saved. --}}
        <style>:root{!! '{'.$settings->cssVariables().'}' !!}</style>
        @vite(['resources/css/app.css', 'resources/js/site.js'])
    </head>
    <body class="{{ $isPreview ? 'leaflet-preview' : 'bg-surface-alt' }} font-sans text-ink antialiased print:bg-transparent">
        @unless ($isPreview)
            <div class="flex flex-wrap items-center justify-center gap-4 p-4 print:hidden">
                @if ($format->isForPrint())
                    <button type="button" data-print class="lift btn-primary"><x-heroicon-o-printer class="size-5" />Print or save as PDF</button>
                @endif
                <button type="button" data-save-image="{{ $name }}" data-save-scale="{{ $format->isForPrint() ? 2 : 1 }}" class="lift {{ $format->isForPrint() ? 'btn-outline' : 'btn-primary' }}"><x-heroicon-o-arrow-down-tray class="size-5" /><span aria-live="polite">Save as picture</span></button>
                <a href="{{ route('admin.leaflets.index', array_filter(['mosque' => $mosque?->id])) }}" class="link-underline text-primary">Back to leaflets</a>
                @if ($mosque && ! $mosque->is_active)
                    <p role="status" class="notice">The link of this mosque is off. Switch it on before you share this.</p>
                @endif
                @if ($isTestAddress)
                    <p role="status" class="notice">This is the test site, so the QR code only works on this computer. Print from the live site.</p>
                @endif
            </div>
        @endunless

        <div class="{{ $isPreview ? '' : 'overflow-x-auto pb-8 print:overflow-visible print:pb-0' }}">
            <main class="leaflet leaflet-{{ $format->value }}">
                <div class="leaflet-top">
                    <x-pattern class="absolute inset-0 size-full text-accent/20" />
                </div>

                <p class="flex items-center gap-[0.8em]">
                    <span class="rounded-[0.5em] bg-surface p-[0.35em]"><img src="{{ $brand->logoUrl() }}" alt="" class="h-[2.6em] w-auto"></span>
                    <span class="font-display text-[1.6em] leading-none font-semibold text-surface">{{ $brand->site_name }}</span>
                </p>

                <div class="text-surface">
                    <h1 class="font-display text-[2.45em] leading-[1.1] font-semibold text-balance">{{ $brand->tagline }}</h1>
                    <p class="mt-[0.4em] text-[1.15em] text-balance">{{ $settings->intro }}</p>
                </div>

                <div class="leaflet-scene"><div class="leaflet-arches">
                    <x-arch class="leaflet-side"><x-portrait person="bride" /></x-arch>
                    <div class="arch leaflet-middle bg-accent p-[0.2em]">
                        <div class="arch flex size-full flex-col items-center justify-end bg-white pb-[7%]">
                            <x-star class="mb-[4%] w-[13%] text-accent" />
                            <div role="img" aria-label="QR code to join {{ $brand->site_name }}" class="w-[78%] [&>svg]:h-auto [&>svg]:w-full">{!! $qrCode !!}</div>
                        </div>
                    </div>
                    <x-arch class="leaflet-side"><x-portrait person="groom" /></x-arch>
                </div></div>

                <div>
                    <p class="text-[1.25em] font-semibold text-primary">Scan the QR code to register</p>
                    <p class="mt-[0.2em] text-[1em] font-medium break-all">{{ $address }}</p>
                </div>

                @if ($discount > 0)
                    <div class="w-full rounded-[0.9em] bg-accent px-[1.4em] py-[0.55em] leading-snug text-primary-deep">
                        <p class="text-[0.95em] font-medium">{{ $settings->offer }}</p>
                        <p class="font-display text-[1.7em] leading-tight font-semibold">{{ $discount }}% off your first membership</p>
                        <p class="text-[0.75em]">First payment only. Renews at the standard price until you cancel.</p>
                    </div>
                @endif

                @if ($isTall)
                    <div class="w-full">
                        <h2 class="font-display text-[1.3em] leading-snug font-semibold text-balance text-primary">{{ $settings->question }}</h2>
                        <ul class="mt-[0.6em] flex flex-wrap justify-center gap-x-[1.6em] gap-y-[0.4em] text-[0.88em] leading-snug">
                            @foreach ($settings->points as $point)
                                <li class="flex gap-[0.4em]"><x-heroicon-s-check-circle class="mt-[0.1em] size-[1.2em] shrink-0 text-accent" />{{ $point }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @if ($settings->for_parents)
                        <p class="flex w-full items-center gap-[1em] rounded-[0.9em] bg-primary/12 px-[1.1em] py-[0.6em] text-start text-[0.86em] leading-snug">
                            <x-heroicon-o-users class="size-[2.4em] shrink-0 text-primary" />
                            <span><strong class="block font-display text-[1.15em] text-primary">For parents too</strong>{{ $settings->for_parents }}</span>
                        </p>
                    @endif
                @endif

                <p class="flex w-full items-center justify-center gap-[0.6em] border-t border-primary/25 pt-[0.8em] text-[0.95em] font-medium text-primary">
                    {{ $mosque ? 'Together with '.$mosque->name.', '.$mosque->city : 'Marriage only. Your photos stay private until you decide.' }}
                </p>
            </main>
        </div>
    </body>
</html>
