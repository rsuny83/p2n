<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Off only on a developer's computer, where emails are usually not delivered.
        $this->migrator->add('site.require_email_verification', ! app()->isLocal());
        $this->migrator->add('site.maximum_photos', 5);
    }
};
