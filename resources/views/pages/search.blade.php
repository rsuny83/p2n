<x-public-layout title="Search Profiles" description="Search Muslim marriage profiles by age, location, education, religious practice and more.">
    <x-page-hero title="Search for someone who shares your values" icon="magnifying-glass">Profiles are visible to members only, to protect everyone's privacy.</x-page-hero>
    <div class="mx-auto max-w-6xl px-5 py-14"><x-quick-search :filters="$filters" /></div>
    <section class="mx-auto max-w-6xl px-5 pb-24">
        @if ($filters)
            <h2 class="sr-only">Your search</h2>
            <dl class="mb-8 flex flex-wrap gap-3">
                @foreach ($filters as $label => $value)
                    <div class="flex gap-2 rounded-control border border-ink/15 bg-panel px-4 py-2 text-sm">
                        <dt>{{ $label }}</dt>
                        <dd class="font-semibold">{{ ucfirst($value) }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
        <div class="relative grid">
            <div class="grid grid-cols-2 gap-5 opacity-60 [grid-area:1/1] lg:grid-cols-4" aria-hidden="true">
                @foreach (['bride', 'groom', 'groom', 'bride'] as $person)
                    <div @class(['rounded-card border border-line shadow-box bg-panel p-5', 'max-lg:hidden' => $loop->index > 1])>
                        <x-arch class="mx-auto aspect-[10/13] w-full"><x-portrait :person="$person" class="scale-110 blur-lg" /></x-arch>
                        <span class="mt-5 block h-4 w-2/3 rounded-full bg-ink/15"></span>
                        <span class="mt-3 block h-3 w-1/2 rounded-full bg-ink/10"></span>
                        <span class="mt-3 block h-3 w-4/5 rounded-full bg-ink/10"></span>
                    </div>
                @endforeach
            </div>
            <div class="z-10 m-4 max-w-lg place-self-center rounded-card bg-primary-dark p-8 text-center text-surface shadow-2xl shadow-primary-deep/40 [grid-area:1/1] sm:p-10">
                <x-heroicon-s-lock-closed class="mx-auto size-9 text-accent-light" />
                <h2 class="mt-4 text-3xl font-semibold">Join to start searching</h2>
                <p class="mt-3 text-surface/85">Create a profile first. Once it has been reviewed, you can search and be found.</p>
                <div class="mt-7 flex flex-wrap justify-center gap-4">
                    <x-button-link :href="route('register')">Create your profile</x-button-link>
                    <x-button-link :href="route('login')" variant="outline">Log in</x-button-link>
                </div>
            </div>
        </div>
    </section>
    <section class="relative isolate overflow-hidden bg-primary-dark py-24 text-surface">
        <x-pattern class="absolute inset-0 -z-10 size-full text-accent/10" />
        <div class="mx-auto max-w-6xl px-5"><x-match-demo /></div>
    </section>
</x-public-layout>
