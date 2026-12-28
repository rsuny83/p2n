<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        @include('partials.brand-head')

        <!-- Scripts -->
        @routes
        @viteReactRefresh
        @vite(['resources/js/app.jsx', "resources/js/Pages/{$page['component']}.jsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        {{-- Drawings used by resources/js/Components/ProfileArch.jsx. --}}
        <div hidden>
            <x-portrait id="portrait-bride" person="bride" />
            <x-portrait id="portrait-groom" person="groom" />
        </div>
        @inertia
    </body>
</html>
