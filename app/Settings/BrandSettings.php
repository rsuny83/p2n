<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class BrandSettings extends Settings
{
    public string $site_name;

    public string $tagline;

    public string $color_primary;

    public string $color_accent;

    public string $color_surface;

    public string $color_ink;

    public string $color_panel;

    public string $color_danger;

    public string $font_heading;

    public string $font_body;

    public int $font_size;

    public ?string $logo;

    public ?string $favicon;

    public ?string $hero_image;

    /**
     * Shown when somebody shares a link in WhatsApp or on social media.
     */
    public ?string $share_image;

    public bool $show_banner_photos;

    /**
     * File names on the uploads disk. Empty means the photos that come with the site.
     */
    public array $banner_photos;

    public ?string $contact_email;

    public ?string $facebook_url;

    public ?string $instagram_url;

    public ?string $youtube_url;

    public ?string $tiktok_url;

    public ?string $x_url;

    public ?string $whatsapp_url;

    public ?string $phone;

    public ?string $address;

    public ?string $top_bar_text;

    public ?string $footer_text;

    /**
     * List of value and label pairs. The settings package cannot parse an array shape here.
     */
    public array $stats;

    public static function group(): string
    {
        return 'brand';
    }

    public function logoUrl(): string
    {
        return asset($this->logo ? "uploads/{$this->logo}" : 'images/logo-mark.png');
    }

    public function faviconUrl(): string
    {
        return asset($this->favicon ? "uploads/{$this->favicon}" : 'images/favicon.png');
    }

    public function heroImageUrl(): ?string
    {
        return $this->hero_image ? asset("uploads/{$this->hero_image}") : null;
    }

    public function shareImageUrl(): string
    {
        return asset($this->share_image ? "uploads/{$this->share_image}" : 'images/share.jpg');
    }

    /**
     * @return list<string>
     */
    public function bannerPhotoUrls(): array
    {
        return match (true) {
            ! $this->show_banner_photos => [],
            $this->banner_photos === [] => array_map(fn (string $photo): string => asset("images/banner/{$photo}"), config('brand.starting_banner_photos')),
            default => array_map(fn (string $photo): string => asset("uploads/{$photo}"), $this->banner_photos),
        };
    }

    /**
     * The two chosen fonts, by the names the build gives them.
     *
     * @return list<string>
     */
    public function fontAliases(): array
    {
        return array_values(array_unique([
            config("brand.fonts.{$this->font_heading}.0"),
            config("brand.fonts.{$this->font_body}.0"),
        ]));
    }

    /**
     * CSS variables that override the theme in resources/css/app.css.
     */
    public function cssVariables(): string
    {
        return collect([
            '--color-primary' => $this->color_primary,
            '--color-accent' => $this->color_accent,
            '--color-surface' => $this->color_surface,
            '--color-ink' => $this->color_ink,
            '--color-panel' => $this->color_panel,
            '--color-danger' => $this->color_danger,
            '--font-display' => "'{$this->font_heading}', ".config("brand.fonts.{$this->font_heading}.1"),
            '--font-sans' => "'{$this->font_body}', ".config("brand.fonts.{$this->font_body}.1"),
            '--base-font-size' => "{$this->font_size}px",
        ])->map(fn (string $value, string $name): string => "{$name}:{$value}")->implode(';');
    }

    public function phoneLink(): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', (string) $this->phone);
    }

    /**
     * @return array<string, string>
     */
    public function socialLinks(): array
    {
        return array_filter([
            'Facebook' => $this->facebook_url,
            'Instagram' => $this->instagram_url,
            'YouTube' => $this->youtube_url,
            'TikTok' => $this->tiktok_url,
            'X' => $this->x_url,
            'WhatsApp' => $this->whatsapp_url,
        ]);
    }
}
