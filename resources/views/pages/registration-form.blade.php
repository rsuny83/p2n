{{-- Three A4 pages with the same questions as online. The answers come from config/profile.php, so both always match. --}}
@php $title = Str::slug($brand->site_name.' registration form '.$mosque?->name); @endphp
<!DOCTYPE html>
<html lang="en-GB">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ $title }}</title>
        @include('partials.brand-head')
        {{-- Every value is validated against a strict format before it is saved. --}}
        <style>:root{!! '{'.$settings->cssVariables().'}' !!}</style>
        @vite(['resources/css/app.css', 'resources/js/site.js'])
    </head>
    <body class="bg-surface-alt font-sans text-ink antialiased print:bg-transparent">
        <div class="flex flex-wrap items-center justify-center gap-4 p-4 print:hidden">
            <button type="button" data-print class="lift btn-primary"><x-heroicon-o-printer class="size-5" />Print or save as PDF</button>
            <a href="{{ route('admin.leaflets.index', array_filter(['mosque' => $mosque?->id])) }}" class="link-underline text-primary">Back to leaflets</a>
            <p>Three pages. Print the first two on both sides of one sheet. The marriage questions on the third are optional.</p>
        </div>

        <div class="grid justify-start gap-6 overflow-x-auto pb-8 sm:justify-center print:block print:overflow-visible print:pb-0">
            <main class="paper-form">
                <header class="-mx-[14mm] -mt-[12mm] flex items-center gap-[5mm] bg-primary px-[14mm] py-[6mm] text-surface">
                    <span class="rounded-control bg-surface p-[1.5mm]"><img src="{{ $brand->logoUrl() }}" alt="" class="h-[14mm] w-auto"></span>
                    <div class="grow">
                        <h1 class="font-display text-[6.6mm] leading-tight font-semibold">Registration form</h1>
                        <p class="text-[3.9mm]">{{ $brand->site_name }}. {{ $brand->tagline }}</p>
                        @if ($mosque)
                            <p class="mt-[0.5mm] font-semibold">{{ $mosque->name }}, {{ $mosque->city }}</p>
                        @endif
                    </div>
                    <div class="w-[27mm] text-center text-[2.7mm] leading-tight">
                        <div class="mx-auto mb-[1mm] size-[20mm] rounded-[1mm] bg-white p-[0.6mm] [&>svg]:size-full">{!! $qrCode !!}</div>
                        Rather online? Scan this.
                    </div>
                </header>

                <p>Please write clearly, and tick one box for each question. A parent or friend may help you, but the person who wants to marry signs the form. You must be 18 or over. Leave open what you do not want to answer now.</p>

                <section class="grid gap-[2.5mm]">
                    <h2>About you</h2>
                    <x-paper-line label="Full name" />
                    <x-paper-line label="Email address" hint="(we send your login here)" />
                    <div class="grid grid-cols-2 gap-[6mm]">
                        <x-paper-line label="Date of birth" hint="day / month / year" />
                        <x-paper-line label="Town or city" />
                    </div>
                    <div class="grid grid-cols-2 items-end gap-[6mm]">
                        <x-paper-choice question="I am a" :options="$options['gender']" :columns="2" />
                        <x-paper-line label="Phone" hint="(if we cannot read something)" />
                    </div>
                </section>

                <section class="grid gap-[4mm]">
                    <h2>Your background</h2>
                    <x-paper-choice question="Have you been married before?" :options="$options['marital_status']" />
                    <x-paper-choice question="Do you have children?" :options="$options['children']" :columns="3" />
                    <x-paper-choice question="Ethnic background" :options="$options['ethnicity']" />
                    <x-paper-choice question="Highest education" :options="$options['education']" />
                    <div class="grid grid-cols-[1fr_1.7fr] gap-[6mm]">
                        <x-paper-line label="Height" />
                        <x-paper-line label="What do you do?" />
                    </div>
                    <x-paper-choice question="Status in the UK (optional)" :options="$options['residency']" :columns="3" />
                </section>

                <p class="text-end text-[3mm]">Please turn over</p>
            </main>

            <section class="paper-form" aria-label="Second page">
                <div class="grid gap-[3.6mm]">
                    <h2>Faith and daily life</h2>
                    <x-paper-choice question="How would you describe your practice?" :options="$options['religious_practice']" :columns="3" />
                    <x-paper-choice question="How often do you pray?" :options="$options['prayer']" />
                    <x-paper-choice question="For women: do you wear hijab?" :options="$options['hijab_or_beard']['female']" />
                    <x-paper-choice question="For men: do you have a beard?" :options="$options['hijab_or_beard']['male']" />
                    <x-paper-choice question="Maslak (optional)" :options="$options['maslak']" />
                    <x-paper-choice question="Do you smoke?" :options="$options['smoking']" :columns="3" />
                    <x-paper-choice question="Would you move for marriage?" :options="$options['relocate']" />
                    <x-paper-choice question="Who may see your photos? You add them online later." :options="$options['photo_privacy']" :columns="3" />
                </div>

                <div class="grid gap-[3mm]">
                    <h2>In your own words</h2>
                    @foreach (['About me' => 'your family, your work, what a normal week looks like', 'Who I am looking for' => 'character, values, plans'] as $label => $hint)
                        <div>
                            <p><strong>{{ $label }}</strong> <span class="text-[3.2mm]">({{ $hint }})</span></p>
                            @for ($line = 0; $line < 4; $line++)
                                <span class="block h-[7.6mm] border-b border-ink/40"></span>
                            @endfor
                        </div>
                    @endforeach
                    <p class="text-[3.2mm]">Please leave out phone numbers and social accounts here. Other members read this.</p>
                </div>

                <div class="grid gap-[2mm] rounded-control border border-primary/50 bg-white p-[4mm]">
                    <p>I am 18 or over. I agree to the terms and the privacy policy on {{ $settings->web_address }}, and to my answers about faith and ethnicity being shown on my profile and used to find matches. {{ $brand->site_name }} may make an account for me with this form.</p>
                    <div class="grid grid-cols-[1.7fr_1fr] gap-[6mm]">
                        <x-paper-line label="Signature" />
                        <x-paper-line label="Date" />
                    </div>
                </div>

                <p class="text-center text-[3.2mm] text-primary">Hand this form to your mosque in a closed envelope. Only the {{ $brand->site_name }} team opens it.</p>
            </section>

            <section class="paper-form" aria-label="Third page">
                <div class="grid gap-[3mm]">
                    <h2>Marriage questions (optional)</h2>
                    <p>These show who shares your plans for faith, family and the future. Members see your answers on your profile. Skip any you like.</p>
                    <x-paper-line label="Full name" hint="(as on the first page)" />
                </div>
                <div class="grid gap-[7mm]">
                    @foreach (config('profile.marriage_questions') as $question => $text)
                        <x-paper-choice :question="$text" :options="$options[$question]" :columns="2" />
                    @endforeach
                </div>
                <p class="text-center text-[3.2mm] text-primary">Put this page in the envelope with the first sheet.</p>
            </section>
        </div>
    </body>
</html>
