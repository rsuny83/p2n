@php
    $steps = [
        ['user-plus', 'Create your profile', 'Register and confirm your email. Describe your faith, family, work and the person you hope to marry, then choose who may see your photos.'],
        ['shield-check', 'We review it', 'Our team reads each new profile and checks its photos before other members can see it.'],
        ['magnifying-glass', 'Meet your matches', 'See suggestions based on your preferences, or search with filters. Save the people you want to think about.'],
        ['chat-bubble-left-right', 'Talk when it is mutual', 'Send an interest. When it is accepted, a private conversation opens for the two of you.'],
    ];
@endphp
<ol class="relative mx-auto max-w-4xl before:absolute before:inset-y-6 before:left-7 before:w-px before:bg-accent/60 md:before:left-1/2">
    @foreach ($steps as [$icon, $heading, $text])
        <li class="relative grid grid-cols-[3.5rem_1fr] items-center gap-5 py-6 md:grid-cols-[1fr_3.5rem_1fr] md:gap-10">
            <span class="relative grid size-14 place-items-center rounded-full border-2 border-accent bg-primary text-accent-light md:col-start-2 md:row-start-1">
                <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-6" />
            </span>
            <div @class(['md:row-start-1', 'md:col-start-1 md:text-right' => $loop->odd, 'md:col-start-3' => $loop->even])>
                <h3 class="text-2xl font-semibold text-primary">{{ $heading }}</h3>
                <p class="mt-2 leading-relaxed">{{ $text }}</p>
            </div>
        </li>
    @endforeach
</ol>
