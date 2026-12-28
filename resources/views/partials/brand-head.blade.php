<link rel="icon" type="image/png" href="{{ $brand->faviconUrl() }}">
<link rel="apple-touch-icon" href="{{ $brand->faviconUrl() }}">
<meta name="theme-color" content="{{ $brand->color_primary }}">
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="{{ $brand->fontsUrl() }}" rel="stylesheet">
{{-- Every value is validated against a strict format before it is saved. --}}
<style>:root{!! '{'.$brand->cssVariables().'}' !!}</style>
