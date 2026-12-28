<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('brand.show_banner_photos', true);
        $this->migrator->add('brand.banner_photos', []);
    }
};
