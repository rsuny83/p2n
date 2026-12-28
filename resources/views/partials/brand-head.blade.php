<link rel="icon" type="image/png" href="{{ $brand->faviconUrl() }}">
<link rel="apple-touch-icon" href="{{ $brand->faviconUrl() }}">
<meta name="theme-color" content="{{ $brand->color_primary }}">
@fonts($brand->fontAliases())
{{-- Every value is validated against a strict format before it is saved. --}}
<style>:root{!! '{'.$brand->cssVariables().'}' !!}</style>
