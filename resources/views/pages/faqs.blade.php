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
        ],
        'Safety' => [
            ...(app(App\Settings\SiteSettings::class)->require_identity_check ? [
                'How do you know that members are real?' => 'New members show our team a photo ID, or a selfie with a code, before we approve them. Other members never see that picture, and we delete it as soon as we have decided.',
            ] : []),
            'What if someone behaves badly?' => 'Block them to stop all contact, and report them so our team can look into it.',
        ],
    ];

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
    <x-page-hero title="Questions, answered plainly" icon="question-mark-circle">Can't find yours? <a class="link-underline" href="{{ route('contact') }}">Ask us</a>.</x-page-hero>
    <div class="mx-auto grid max-w-6xl gap-12 px-5 py-20 lg:grid-cols-[15rem_1fr] lg:py-28">
        <nav aria-label="Question topics" class="flex flex-wrap gap-2 self-start lg:sticky lg:top-28 lg:grid">
            @foreach (array_keys($groups) as $group)
                <a href="#{{ Str::slug($group) }}" class="rounded-control border border-ink/15 px-5 py-2.5 font-medium transition hover:border-primary hover:bg-primary hover:text-surface">{{ $group }}</a>
            @endforeach
        </nav>
        <div class="grid gap-16">
            @foreach ($groups as $group => $questions)
                <section id="{{ Str::slug($group) }}" class="scroll-mt-28">
                    <h2 class="section-title mb-4 text-primary">{{ $group }}</h2>
                    @foreach ($questions as $question => $answer)
                        <x-faq-item :question="$question">{{ $answer }}</x-faq-item>
                    @endforeach
                </section>
            @endforeach
        </div>
    </div>
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) !!}</script>
</x-public-layout>
