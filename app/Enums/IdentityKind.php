<?php

namespace App\Enums;

enum IdentityKind: string
{
    case PhotoId = 'photo_id';
    case Selfie = 'selfie';

    public function label(): string
    {
        return match ($this) {
            self::PhotoId => 'Photo ID',
            self::Selfie => 'Selfie with a code',
        };
    }
}
