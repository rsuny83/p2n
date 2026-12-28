<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (config('brand.defaults') as $name => $value) {
            $this->migrator->add("brand.{$name}", $value);
        }

        foreach (['logo', 'favicon', 'hero_image', 'contact_email', 'facebook_url', 'instagram_url', 'youtube_url', 'tiktok_url'] as $name) {
            $this->migrator->add("brand.{$name}", null);
        }
    }
};
