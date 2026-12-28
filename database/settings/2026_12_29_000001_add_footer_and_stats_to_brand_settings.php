<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('brand.stats', config('brand.starting_stats'));
        $this->migrator->add('brand.footer_text', config('brand.starting_footer_text'));

        foreach (['phone', 'address', 'x_url', 'whatsapp_url'] as $name) {
            $this->migrator->add("brand.{$name}", null);
        }
    }
};
