<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Requires enough contrast between two hex colours. The default is WCAG AA for text.
 */
class ReadableAgainst implements ValidationRule
{
    public function __construct(
        private mixed $background,
        private string $backgroundName,
        private float $minimum = 4.5,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach ([$value, $this->background] as $color) {
            if (! is_string($color) || ! preg_match('/^#[0-9a-f]{6}$/i', $color)) {
                return;
            }
        }

        $luminances = [$this->luminance($value), $this->luminance($this->background)];

        if ((max($luminances) + 0.05) / (min($luminances) + 0.05) < $this->minimum) {
            $fail("This colour is too close to the {$this->backgroundName} colour to read easily.");
        }
    }

    private function luminance(string $hex): float
    {
        [$red, $green, $blue] = array_map(function (string $channel): float {
            $level = hexdec($channel) / 255;

            return $level <= 0.04045 ? $level / 12.92 : (($level + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }
}
