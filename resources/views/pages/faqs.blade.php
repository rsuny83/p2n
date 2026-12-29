@php
    $membership = app(App\Settings\MembershipSettings::class);
    $groups = [
        'Joining' => [
            'Who can join?' => 'Muslims aged 18 or over who are looking for marriage.',
            'Why is my profile not visible yet?' => 'Every new profile is reviewed before other members can see it.',
            'My mosque gave me a link. What does it do?' => 'It tells us which mosque introduced you. Registration works in the same way.'.($membership->is_required && $membership->mosque_discount > 0 ? " Your first membership payment is {$membership->mosque_discount}% lower." : ''),
        ],
        'Privacy' => [
            'Who can see my profile?' => 'Logged-in members only, once our team has reviewed it.',
            'Who can see my photos?' => 'You decide. Photo privacy settings let you limit who sees your pictures.',
        ],
        'Matches and messages' => [
            'How are matches suggested?' => 'We score profiles on age, location, marital status, ethnicity, education, religious practice, children and relocation. Our team can also suggest a match.',
            'Can anyone message me?' => 'No. Messaging opens only after one of you sends an interest and the other accepts it.',
        ],
        'Membership' => [
            'What is free?' => 'Your profile, browsing members, the basic search, sending and receiving interests, photo privacy, and answering people who write to you.',
            'What does a membership add?' => 'You can start conversations with your mutual matches, see all your matches, and use every search filter. Everyone gets the same features at the same price.',
            'Can I cancel?' => 'Yes, at any time in your account. No more payments are taken, and your membership stays open until the last day you paid for.',
            'Can I get a refund?' => 'Membership fees are generally not refunded, except where UK consumer law gives you the right to a refund, or in exceptional circumstances. Please contact us if you think this applies to you.',
        ],
        'Safety' => [
            ...(app(App\Settings\SiteSettings::class)->require_identity_check ? [
                'How do you know that members are real?' => 'New members show our team a photo ID, or a selfie with a code, before we approve them. Other members never see that picture, and we delete it as soon as we have decided.',
            ] : []),
            'What if someone behaves badly?' => 'Block them to stop all contact, and report them so our team can look into it.',
        ],
    ];

    $icons = ['Joining' => 'user-plus', 'Privacy' => 'lock-closed', 'Matches and messages' => 'chat-bubble-left-right', 'Membership' => 'sparkles', 'Safety' => 'shield-check'];
    $columns = [['Joining', 'Privacy'], ['Matches and messages', 'Membership'], ['Safety']];

    $structuredData = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($groups)->collapse()->map(fn (string $answer, string $question): array => [
            '@type' => 'Question',
            'name' => $question,
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
        ])->values()->all(),
    ];
@endphp
<x-public-layout title="FAQs" description="Answers about profiles, photo privacy, messaging and safety.">
    <x-page-hero title="Questions, answered plainly">
        Pick a question, or search for a word.
        <x-slot:aside>
            <div data-faq-search hidden class="rise rise-late">
                <label for="faq-search" class="sr-only">Search the questions</label>
                <div class="control">
                    <x-heroicon-o-magnifying-glass class="control-icon" />
                    <input id="faq-search" type="search" placeholder="For example, photos or cancel" autocomplete="off" class="control-input">
                </div>
                <p role="status" class="mt-2 min-h-5 text-sm text-surface/85"></p>
            </div>
        </x-slot:aside>
    </x-page-hero>
    <div data-faq class="mx-auto grid max-w-6xl items-start gap-5 px-5 py-10 md:grid-cols-2 lg:grid-cols-3 lg:py-14">
        @foreach ($columns as $column)
            <div @class(['grid gap-5', 'md:max-lg:col-span-2 md:max-lg:grid-cols-2' => $loop->last])>
                @foreach ($column as $group)
                    <section id="{{ Str::slug($group) }}" class="scroll-mt-28 self-start rounded-card border border-line bg-panel px-5 pt-4 pb-1.5 shadow-box">
                        <h2 class="flex items-center gap-2.5 pb-2 text-lg font-semibold text-primary">
                            <span class="grid size-8 place-items-center rounded-control bg-surface-alt text-accent-dark"><x-dynamic-component :component="'heroicon-o-'.$icons[$group]" class="size-4.5" /></span>
                            {{ $group }}
                        </h2>
                        @foreach ($groups[$group] as $question => $answer)
                            <x-faq-item :question="$question">{{ $answer }}</x-faq-item>
                        @endforeach
                    </section>
                @endforeach
                @if ($loop->last)
                    <aside class="relative isolate self-start overflow-hidden rounded-card bg-primary-dark p-5 text-surface shadow-box">
                        <x-pattern class="absolute inset-0 -z-10 size-full text-accent/12" />
                        <h2 class="text-lg font-semibold">Can't find your question?</h2>
                        <p class="mt-1 leading-relaxed text-surface/85">Write to us and a person will answer.</p>
                        <a href="{{ route('contact') }}" class="lift btn-accent mt-4"><x-heroicon-o-envelope class="size-5" /> Ask us</a>
                    </aside>
                @endif
            </div>
        @endforeach
    </div>
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) !!}</script>
</x-public-layout>
