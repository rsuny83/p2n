<div data-match-demo {{ $attributes->class('grid items-center gap-12 lg:grid-cols-[1.2fr_1fr]') }}>
    <fieldset>
        <legend class="section-title">What would you both agree on?</legend>
        <p class="mt-4 max-w-lg text-lg text-surface/85">Tick the things you would share with your match and watch the score change. Members see a score like this on every suggestion.</p>
        <div class="mt-8 flex flex-wrap gap-3">
            @foreach (['Religious practice' => true, 'Location' => true, 'Age range' => true, 'Children' => true, 'Education' => true, 'Marital status' => true, 'Ethnicity' => false, 'Relocating' => false] as $factor => $isShared)
                <label class="flex items-center gap-2.5 rounded-control border border-surface/35 px-5 py-3 font-medium transition hover:border-accent has-checked:border-accent has-checked:bg-accent has-checked:text-primary-deep has-focus-visible:outline-2 has-focus-visible:outline-offset-3 has-focus-visible:outline-accent-light">
                    <input type="checkbox" @checked($isShared) class="size-4 rounded-control border-surface/60 bg-transparent text-primary-deep focus:ring-0 focus:ring-offset-0">
                    {{ $factor }}
                </label>
            @endforeach
        </div>
    </fieldset>
    <div class="relative mx-auto grid aspect-square w-full max-w-80 place-items-center">
        <div class="score-ring absolute inset-0 rounded-full"></div>
        <p class="text-center">
            <output class="block font-display text-7xl font-semibold text-accent-light">75%</output>
            <span class="mt-2 block text-surface/85">example match</span>
        </p>
    </div>
</div>
