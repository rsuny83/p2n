<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (config('brand.starting_extra_colors') as $name => $color) {
            $this->migrator->add("brand.{$name}", $color);
        }
    }
};
