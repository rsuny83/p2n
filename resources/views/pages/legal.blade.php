@php
    $slug = request()->route()->getName();
    $title = App\Models\Page::Titles[$slug];
    $page = App\Models\Page::firstWhere('slug', $slug);
@endphp
<x-public-layout :title="$title" :description="$title.' of '.$brand->site_name.'.'" :noindex="$page === null">
    <x-page-hero :title="$title" icon="document-text">{{ $page ? "Last changed on {$page->updated_at->format('j F Y')}." : 'This page is being prepared.' }}</x-page-hero>
    <div class="long-text mx-auto max-w-3xl px-5 py-16 lg:py-20">
        @if ($page)
            {{ $page->html() }}
        @else
            <p>The full text will be published here before registration opens. Please <a href="{{ route('contact') }}">contact us</a> with any questions.</p>
        @endif
    </div>
</x-public-layout>
