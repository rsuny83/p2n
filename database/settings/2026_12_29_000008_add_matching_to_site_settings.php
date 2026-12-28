<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.match_weights', [
            'religious_practice' => 9,
            'age' => 8,
            'location' => 7,
            'marital_status' => 6,
            'children' => 6,
            'education' => 5,
            'relocate' => 5,
            'ethnicity' => 4,
        ]);
        $this->migrator->add('site.minimum_match_score', 60);
    }
};
