{{-- Figures and icons are managed under Admin > Brand settings. The bar hides itself when there are none. --}}
@if ($brand->stats)
    <section aria-label="{{ $brand->site_name }} in numbers" {{ $attributes }}>
        <dl class="grid grid-cols-2 lg:flex lg:justify-between">
            @foreach ($brand->stats as $stat)
                <div class="group grid grid-cols-[auto_1fr] items-center gap-x-4 py-6 pe-4">
                    <dt class="col-start-2 leading-snug">{{ $stat['label'] }}</dt>
                    <dd class="contents">
                        <x-dynamic-component :component="'heroicon-o-'.$stat['icon']" class="col-start-1 row-span-2 row-start-1 size-9 text-accent-dark transition duration-300 [stroke-width:1.2] group-hover:-translate-y-1 sm:size-11" />
                        <span data-count class="col-start-2 row-start-1 font-display text-4xl leading-none font-semibold text-primary sm:text-5xl">{{ $stat['value'] }}</span>
                    </dd>
                </div>
            @endforeach
        </dl>
    </section>
@endif
