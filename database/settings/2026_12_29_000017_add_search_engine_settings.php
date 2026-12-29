<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Off, so that a preview address never ends up in Google.
        $this->migrator->add('site.allow_search_engines', false);
        $this->migrator->add('brand.share_image', null);
    }
};
