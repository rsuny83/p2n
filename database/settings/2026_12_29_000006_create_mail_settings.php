<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('mail.host', null);
        $this->migrator->add('mail.port', 465);
        $this->migrator->add('mail.username', null);
        $this->migrator->add('mail.password', null, encrypted: true);
        $this->migrator->add('mail.from_address', null);
        $this->migrator->add('mail.from_name', config('app.name'));
    }
};
