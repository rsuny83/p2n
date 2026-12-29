<?php

namespace App\Enums;

use App\Settings\MembershipSettings;

/**
 * How long one payment lasts. Every plan has the same features.
 */
enum MembershipPlan: string
{
    case Monthly = 'monthly';
    case HalfYearly = 'half_yearly';
    case Yearly = 'yearly';

    /**
     * The name that the super admin gave it.
     */
    public function label(): string
    {
        return app(MembershipSettings::class)->plans[$this->value]['name'];
    }

    public function months(): int
    {
        return match ($this) {
            self::Monthly => 1,
            self::HalfYearly => 6,
            self::Yearly => 12,
        };
    }

    /**
     * As in "£7.99 every month".
     */
    public function period(): string
    {
        return match ($this) {
            self::Monthly => 'month',
            self::HalfYearly => '6 months',
            self::Yearly => 'year',
        };
    }
}
