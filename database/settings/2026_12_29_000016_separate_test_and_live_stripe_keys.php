<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Payments have never been live before this change, so any saved keys are test keys.
        $this->migrator->rename('membership.stripe_secret', 'membership.test_secret');
        $this->migrator->rename('membership.stripe_webhook_secret', 'membership.test_webhook_secret');
        $this->migrator->add('membership.live_secret', null, encrypted: true);
        $this->migrator->add('membership.live_webhook_secret', null, encrypted: true);
        $this->migrator->add('membership.stripe_mode', 'test');
    }
};
