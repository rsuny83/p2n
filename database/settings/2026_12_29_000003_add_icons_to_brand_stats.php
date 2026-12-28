<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Give figures saved before icons existed the starting icon for their position.
     */
    public function up(): void
    {
        $this->migrator->update('brand.stats', fn (array $stats): array => array_map(
            fn (array|object $stat, int $position): array => ['icon' => config("brand.starting_stats.{$position}.icon"), ...(array) $stat],
            $stats,
            array_keys($stats),
        ));
    }
};
