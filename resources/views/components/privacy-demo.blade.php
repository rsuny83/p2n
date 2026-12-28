{{-- Works without JavaScript: the photos react to the chosen option. --}}
<div {{ $attributes->class('group grid gap-10 lg:grid-cols-[1fr_1.15fr] lg:items-center') }}>
    <fieldset>
        <legend class="section-title text-primary">Try it: who can see your photos?</legend>
        <p class="mt-4 max-w-md text-lg">Choose an option and see what other members would see. You can change this whenever you like.</p>
        <div class="mt-8 grid gap-3">
            @foreach (config('profile.options.photo_privacy') as $value => $label)
                <label class="flex items-center gap-4 rounded-card border border-ink/15 bg-panel p-4 transition has-checked:border-primary has-checked:bg-primary has-checked:text-surface">
                    <input type="radio" name="privacy_demo" value="{{ $value }}" @checked($value === 'accepted') class="size-5 border-ink/40 text-accent focus:ring-accent">
                    <span><span class="block text-lg font-semibold">{{ $label }}</span><span class="opacity-85">{{ config("profile.photo_privacy_hints.{$value}") }}</span></span>
                </label>
            @endforeach
        </div>
    </fieldset>
    <div class="grid grid-cols-2 gap-4 sm:gap-8" aria-hidden="true">
        <figure>
            <x-arch class="aspect-[10/13]">
                <x-portrait person="bride" class="scale-110 blur-xl transition duration-300 group-has-[[value=members]:checked]:scale-100 group-has-[[value=members]:checked]:blur-none" />
                <span class="absolute inset-0 grid place-items-center transition group-has-[[value=members]:checked]:opacity-0"><x-heroicon-s-lock-closed class="size-12 rounded-full bg-primary-deep p-3 text-accent-light" /></span>
            </x-arch>
            <figcaption class="mt-4 text-center font-medium">What a new visitor sees</figcaption>
        </figure>
        <figure class="translate-y-8 sm:translate-y-12">
            <x-arch class="aspect-[10/13]">
                <x-portrait person="bride" class="transition duration-300 group-has-[[value=nobody]:checked]:scale-110 group-has-[[value=nobody]:checked]:blur-xl" />
                <span class="absolute inset-0 grid place-items-center opacity-0 transition group-has-[[value=nobody]:checked]:opacity-100"><x-heroicon-s-lock-closed class="size-12 rounded-full bg-primary-deep p-3 text-accent-light" /></span>
            </x-arch>
            <figcaption class="mt-4 text-center font-medium">What someone you accepted sees</figcaption>
        </figure>
    </div>
</div>
