<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Move sites that still use the first default fonts to the new ones. A font chosen by the super admin stays.
     */
    public function up(): void
    {
        $this->migrator->update('brand.font_heading', fn (string $font): string => $font === 'Playfair Display' ? 'El Messiri' : $font);
        $this->migrator->update('brand.font_body', fn (string $font): string => $font === 'Figtree' ? 'Albert Sans' : $font);
    }
};
