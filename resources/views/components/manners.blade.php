<section class="relative isolate overflow-hidden bg-primary-deep py-24 text-surface">
    <x-pattern class="absolute inset-0 -z-10 size-full text-accent/10" />
    <div class="mx-auto grid max-w-6xl gap-12 px-5 lg:grid-cols-[1fr_1.4fr]">
        <div>
            <h2 class="section-title">The manners we ask for</h2>
            <p class="mt-5 text-lg text-surface/85">Good character is part of the search. Everyone agrees to the same standards.</p>
        </div>
        <ul class="grid gap-x-10 sm:grid-cols-2">
            @foreach ([
                'Be truthful' => 'Describe yourself as you are, including your marital status and children.',
                'Use real, recent photos' => 'No borrowed pictures and no heavy filters.',
                'Keep contact details private' => 'Leave phone numbers and social accounts out of your profile.',
                'Speak with respect' => 'Be kind when you are interested, and when you are not.',
            ] as $heading => $text)
                <li class="border-t border-line py-6">
                    <h3 class="text-xl font-semibold text-accent-light">{{ $heading }}</h3>
                    <p class="mt-2 text-surface/85">{{ $text }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>
