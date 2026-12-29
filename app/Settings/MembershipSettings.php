<?php

namespace App\Settings;

use App\Enums\MembershipPlan;
use Spatie\LaravelSettings\Settings;

/**
 * Prices, the mosque discount and the Stripe account. All prices are in pence.
 */
class MembershipSettings extends Settings
{
    /**
     * While this is off, every member may use everything and nobody can pay.
     */
    public bool $is_required;

    public int $monthly_price;

    public int $half_yearly_price;

    public int $yearly_price;

    /**
     * Percent off the first payment for members who joined through a mosque.
     */
    public int $mosque_discount;

    /**
     * How many matches on the dashboard are free.
     */
    public int $free_matches;

    public ?string $stripe_secret;

    /**
     * Proves that a message about a payment really comes from Stripe.
     */
    public ?string $stripe_webhook_secret;

    public static function group(): string
    {
        return 'membership';
    }

    /**
     * @return list<string>
     */
    public static function encrypted(): array
    {
        return ['stripe_secret', 'stripe_webhook_secret'];
    }

    public function priceOf(MembershipPlan $plan): int
    {
        return $this->{$plan->value.'_price'};
    }

    /**
     * Payments with a test key are not real.
     */
    public function isTest(): bool
    {
        return str_contains((string) $this->stripe_secret, '_test_');
    }

    /**
     * Use this Stripe account from now on.
     */
    public function apply(): void
    {
        config([
            'cashier.secret' => $this->stripe_secret,
            'cashier.webhook.secret' => $this->stripe_webhook_secret,
            'cashier.currency' => 'gbp',
            'cashier.currency_locale' => 'en_GB',
        ]);
    }
}
