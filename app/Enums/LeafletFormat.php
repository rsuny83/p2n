<?php

namespace App\Enums;

enum LeafletFormat: string
{
    case A5 = 'a5';
    case A4 = 'a4';
    case Post = 'post';
    case Story = 'story';

    public function label(): string
    {
        return match ($this) {
            self::A5 => 'A5 leaflet',
            self::A4 => 'A4 poster',
            self::Post => 'Square post',
            self::Story => 'Story',
        };
    }

    public function purpose(): string
    {
        return match ($this) {
            self::A5 => 'To hand out',
            self::A4 => 'For the noticeboard',
            self::Post => 'Facebook, Instagram, newsletters',
            self::Story => 'WhatsApp and Instagram stories',
        };
    }

    public function isForPrint(): bool
    {
        return $this === self::A5 || $this === self::A4;
    }
}
