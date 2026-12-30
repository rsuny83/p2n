<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('site.match_weights', fn (array|object $weights): array => [...(array) $weights, 'marriage_plans' => 8]);
    }
};
