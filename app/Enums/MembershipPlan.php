<?php

namespace App\Enums;

/**
 * How long one payment lasts. Every plan has the same features.
 */
enum MembershipPlan: string
{
    case Monthly = 'monthly';
    case HalfYearly = 'half_yearly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Monthly',
            self::HalfYearly => 'Six months',
            self::Yearly => 'Yearly',
        };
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
