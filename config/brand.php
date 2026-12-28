<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default brand
    |--------------------------------------------------------------------------
    |
    | Starting values for a new installation. Once installed, the super admin
    | changes them under Admin > Brand settings and the database value wins.
    |
    */

    'defaults' => [
        'site_name' => env('APP_NAME', 'Path2Nikah'),
        'tagline' => env('BRAND_TAGLINE', 'A Better Path to Marriage'),
        'color_primary' => env('BRAND_COLOR_PRIMARY', '#14482f'),
        'color_accent' => env('BRAND_COLOR_ACCENT', '#c29a55'),
        'color_surface' => env('BRAND_COLOR_SURFACE', '#fbf5ec'),
        'color_ink' => env('BRAND_COLOR_INK', '#1f2a24'),
        'font_heading' => env('BRAND_FONT_HEADING', 'Poppins'),
        'font_body' => env('BRAND_FONT_BODY', 'DM Sans'),
        'font_size' => (int) env('BRAND_FONT_SIZE', 16),
    ],

    /*
    | Shown in the home page bar and the footer until the super admin edits them.
    | Only use figures that are true.
    */

    'starting_stats' => [
        ['icon' => 'identification', 'value' => '18+', 'label' => 'Adults only'],
        ['icon' => 'sparkles', 'value' => '8', 'label' => 'Things we match you on'],
        ['icon' => 'eye-slash', 'value' => '3', 'label' => 'Levels of photo privacy'],
        ['icon' => 'check-badge', 'value' => '1', 'label' => 'Membership, all included'],
    ],

    'starting_extra_colors' => [
        'color_panel' => '#ffffff',
        'color_danger' => '#b42318',
    ],

    /*
    | Behind the home page banner until the super admin adds other photos. From Unsplash, free to use:
    | afiq fatah, Rasheed Kemy, Haniff Razak and Rio Syhputra.
    */

    'starting_banner_photos' => ['couple.webp', 'ring.webp', 'mehndi.webp', 'bride.webp'],

    'maximum_banner_photos' => 6,

    /*
    | Icons the super admin can choose for the numbers bar: Heroicon => name.
    */

    'stat_icons' => [
        'identification' => 'ID card',
        'sparkles' => 'Sparkles',
        'eye-slash' => 'Hidden eye',
        'check-badge' => 'Check badge',
        'heart' => 'Heart',
        'users' => 'People',
        'user' => 'Person',
        'user-plus' => 'New member',
        'shield-check' => 'Shield',
        'building-library' => 'Mosque or building',
        'chat-bubble-left-right' => 'Conversation',
        'map-pin' => 'Location',
    ],

    'starting_top_bar_text' => 'Private introductions for Muslims, for marriage only',

    'starting_footer_text' => 'A private place for Muslims who are serious about marriage.',

    /*
    | Fonts the super admin can choose from: name => [slug, fallback]. The files come from vite.config.js.
    */

    'fonts' => [
        'DM Sans' => ['dm-sans', 'ui-sans-serif, system-ui, sans-serif'],
        'El Messiri' => ['el-messiri', 'Georgia, serif'],
        'Marcellus' => ['marcellus', 'Georgia, serif'],
        'Bona Nova' => ['bona-nova', 'Georgia, serif'],
        'Albert Sans' => ['albert-sans', 'ui-sans-serif, system-ui, sans-serif'],
        'Hanken Grotesk' => ['hanken-grotesk', 'ui-sans-serif, system-ui, sans-serif'],
        'Mulish' => ['mulish', 'ui-sans-serif, system-ui, sans-serif'],
        'Playfair Display' => ['playfair-display', 'Georgia, serif'],
        'Cormorant Garamond' => ['cormorant-garamond', 'Georgia, serif'],
        'Lora' => ['lora', 'Georgia, serif'],
        'Libre Baskerville' => ['libre-baskerville', 'Georgia, serif'],
        'Figtree' => ['figtree', 'ui-sans-serif, system-ui, sans-serif'],
        'Inter' => ['inter', 'ui-sans-serif, system-ui, sans-serif'],
        'Nunito Sans' => ['nunito-sans', 'ui-sans-serif, system-ui, sans-serif'],
        'Poppins' => ['poppins', 'ui-sans-serif, system-ui, sans-serif'],
    ],

];
