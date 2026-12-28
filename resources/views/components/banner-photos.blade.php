{{-- Photos behind the home page banner that fade into each other. Only the first one loads with the page. --}}
<div data-banner aria-hidden="true" class="banner-photos">
    @foreach ($brand->bannerPhotoUrls() as $url)
        <img alt="" @if ($loop->first) src="{{ $url }}" fetchpriority="high" data-shown @else data-src="{{ $url }}" @endif>
    @endforeach
</div>
