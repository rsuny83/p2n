<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Wording and colours of everything that is printed or shared. The logo, the
 * tagline and the fonts come from the brand settings.
 */
class LeafletSettings extends Settings
{
    public string $color_primary;

    public string $color_accent;

    public string $color_surface;

    public string $intro;

    public string $question;

    /**
     * @var array<int, string>
     */
    public array $points;

    public ?string $for_parents;

    public string $offer;

    public string $web_address;

    public static function group(): string
    {
        return 'leaflet';
    }

    /**
     * Take the place of the brand colours on the leaflet. All other shades follow.
     */
    public function cssVariables(): string
    {
        return "--color-primary:{$this->color_primary};--color-accent:{$this->color_accent};--color-surface:{$this->color_surface}";
    }
}
