@if ($brand->socialLinks())
    <ul {{ $attributes->class('flex flex-wrap gap-3') }}>
        @foreach ($brand->socialLinks() as $network => $url)
            <li><a href="{{ $url }}" rel="noopener" target="_blank" aria-label="{{ $network }}" class="lift grid size-11 place-items-center rounded-full border border-accent/60 text-accent-light hover:bg-accent hover:text-primary-deep"><x-dynamic-component :component="'social.'.Str::lower($network)" class="size-5" /></a></li>
        @endforeach
    </ul>
@endif
