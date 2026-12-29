{{-- Who is logged in, with the pages that belong to them. Opened and closed by resources/js/site.js. --}}
@php
    $user = auth()->user();
    $profile = $user->profile;
    $links = array_filter([
        ['dashboard', 'Dashboard', 'home'],
        $profile ? ['members.index', 'Find a match', 'magnifying-glass'] : null,
        $profile?->status === App\Enums\ProfileStatus::Approved ? ['interests.index', 'Interests', 'heart'] : null,
        $profile?->wasApproved() ? ['messages.index', 'Messages', 'chat-bubble-left-right'] : null,
        $profile ? ['my-profile.show', 'My profile', 'identification'] : null,
        $profile && app(App\Settings\MembershipSettings::class)->is_required ? ['membership.show', 'Membership', 'sparkles'] : null,
        $user->can('review profiles') ? ['admin.reviews.index', 'Reviews', 'clipboard-document-check'] : null,
        ['profile.edit', 'Settings', 'cog-6-tooth'],
    ]);
@endphp

<div data-user-menu class="relative">
    <button type="button" aria-expanded="false" aria-controls="user-menu" class="user-chip">
        <span class="user-photo">
            @if ($photoUrl = $profile?->ownPhotoUrl())
                <img src="{{ $photoUrl }}" alt="" width="44" height="44" class="size-full object-cover object-top">
            @elseif ($profile)
                <x-portrait :person="$profile->gender === 'female' ? 'bride' : 'groom'" class="size-full" />
            @else
                {{ Str::upper(Str::substr($user->name, 0, 1)) }}
            @endif
        </span>
        <span class="text-start leading-tight max-sm:sr-only">
            <span class="block text-xs font-medium text-ink/70">{{ $user->roleLabel() }}</span>
            <span class="block max-w-36 truncate font-display text-base font-semibold text-primary">{{ $user->name }}</span>
        </span>
        <x-heroicon-o-chevron-down class="size-4 text-accent-dark transition max-sm:hidden" />
    </button>

    <div id="user-menu" hidden class="rise absolute end-0 top-full z-40 mt-3 w-64 rounded-card border border-line bg-panel p-2 text-ink shadow-xl shadow-primary-deep/20">
        @foreach ($links as [$name, $label, $icon])
            <a href="{{ route($name) }}" class="user-menu-link"><x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5 text-accent-dark" />{{ $label }}</a>
        @endforeach
        <form action="{{ route('logout') }}" method="POST" class="mt-2 border-t border-line pt-2">
            @csrf
            <button class="user-menu-link w-full"><x-heroicon-o-arrow-right-start-on-rectangle class="size-5 text-accent-dark" />Log out</button>
        </form>
    </div>
</div>
