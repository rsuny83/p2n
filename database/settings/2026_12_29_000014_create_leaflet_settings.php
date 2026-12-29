<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('leaflet.color_primary', '#4f6b57');
        $this->migrator->add('leaflet.color_accent', '#c9a45c');
        $this->migrator->add('leaflet.color_surface', '#fbf6ea');
        $this->migrator->add('leaflet.intro', 'Connecting hearts, families and communities.');
        $this->migrator->add('leaflet.question', 'Looking for a meaningful, halal way to find your future spouse?');
        $this->migrator->add('leaflet.points', [
            'Marriage-focused introductions',
            'Personalised compatibility matching',
            'Privacy-controlled photographs',
            'Respectful communication',
            'Local mosque community partnerships',
        ]);
        $this->migrator->add('leaflet.for_parents', 'Looking for a suitable spouse for your son or daughter? Help them to join, and look through the introductions together as a family.');
        $this->migrator->add('leaflet.offer', 'Exclusive mosque community offer');
        $this->migrator->add('leaflet.web_address', 'www.path2nikah.co.uk');
    }
};
