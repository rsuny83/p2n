{{-- Thin bar above the header. Text, contact details and social links come from Admin > Brand settings. --}}
<div class="bg-accent text-sm font-medium text-primary-deep">
    <div class="mx-auto flex min-h-10 max-w-6xl items-center justify-center gap-x-8 px-5 py-2 lg:justify-between">
        @if ($brand->top_bar_text)
            <p class="text-center">{{ $brand->top_bar_text }}</p>
        @endif
        <ul @class(['ms-auto items-center gap-6 whitespace-nowrap lg:flex', 'hidden' => $brand->top_bar_text, 'flex' => ! $brand->top_bar_text])>
            @if ($brand->phone)
                <li><a href="{{ $brand->phoneLink() }}" class="flex items-center gap-2 hover:underline"><x-heroicon-o-phone class="size-4" />{{ $brand->phone }}</a></li>
            @endif
            @if ($brand->contact_email)
                <li class="max-sm:hidden"><a href="mailto:{{ $brand->contact_email }}" class="flex items-center gap-2 hover:underline"><x-heroicon-o-envelope class="size-4" />{{ $brand->contact_email }}</a></li>
            @endif
            <li><a href="{{ route('faqs') }}" class="hover:underline">FAQs</a></li>
            <li><a href="{{ route('contact') }}" class="hover:underline">Contact</a></li>
            @if ($brand->socialLinks())
                <li class="flex items-center gap-1 border-s border-primary-deep/30 ps-4 max-sm:hidden">
                    @foreach ($brand->socialLinks() as $network => $url)
                        <a href="{{ $url }}" rel="noopener" target="_blank" aria-label="{{ $network }}" class="grid size-7 place-items-center rounded-full transition hover:bg-primary-deep hover:text-accent-light"><x-dynamic-component :component="'social.'.Str::lower($network)" class="size-3.5" /></a>
                    @endforeach
                </li>
            @endif
        </ul>
    </div>
</div>
