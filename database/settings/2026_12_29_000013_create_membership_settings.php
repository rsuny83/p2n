<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('membership.is_required', false);
        $this->migrator->add('membership.monthly_price', 799);
        $this->migrator->add('membership.half_yearly_price', 3999);
        $this->migrator->add('membership.yearly_price', 5999);
        $this->migrator->add('membership.mosque_discount', 20);
        $this->migrator->add('membership.free_matches', 2);
        $this->migrator->add('membership.stripe_secret', null, encrypted: true);
        $this->migrator->add('membership.stripe_webhook_secret', null, encrypted: true);
    }
};
