<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.interests_per_day', 10);
        $this->migrator->add('site.email_interests', true);
        $this->migrator->add('site.email_messages', true);
    }
};
