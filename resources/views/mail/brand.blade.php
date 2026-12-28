{{-- Email theme: Laravel's default styles with the colours from the brand settings. --}}
@php $brand = app(App\Settings\BrandSettings::class); @endphp
@include('mail::themes.default')

body, .wrapper, .body { background-color: {{ $brand->color_surface }}; color: {{ $brand->color_ink }}; }
.body { border-color: {{ $brand->color_surface }}; }
.inner-body { background-color: {{ $brand->color_panel }}; border-color: {{ $brand->color_accent }}; }
p, li, td, .panel-content, .panel-content p { color: {{ $brand->color_ink }}; }
h1, h2, h3, .header a, a { color: {{ $brand->color_primary }}; }
.button-primary { background-color: {{ $brand->color_primary }}; border-color: {{ $brand->color_primary }}; color: {{ $brand->color_surface }}; }
.panel { border-left-color: {{ $brand->color_accent }}; }
.panel-content { background-color: {{ $brand->color_surface }}; }
