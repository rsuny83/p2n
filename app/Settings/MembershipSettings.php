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

    /**
     * Which keys the site uses: 'test' for pretend payments, 'live' for real ones.
     */
    public string $stripe_mode;

    public ?string $test_secret;

    /**
     * Proves that a message about a payment really comes from Stripe.
     */
    public ?string $test_webhook_secret;

    public ?string $live_secret;

    public ?string $live_webhook_secret;

    public static function group(): string
    {
        return 'membership';
    }

    /**
     * @return list<string>
     */
    public static function encrypted(): array
    {
        return ['test_secret', 'test_webhook_secret', 'live_secret', 'live_webhook_secret'];
    }

    public function priceOf(MembershipPlan $plan): int
    {
        return $this->{$plan->value.'_price'};
    }

    /**
     * Payments in test mode are not real.
     */
    public function isTest(): bool
    {
        return $this->stripe_mode !== 'live';
    }

    /**
     * Use the keys of the chosen mode from now on, or the test keys whatever the mode is.
     */
    public function apply(bool $forceTest = false): void
    {
        $isTest = $forceTest || $this->isTest();

        config([
            'cashier.secret' => $isTest ? $this->test_secret : $this->live_secret,
            'cashier.webhook.secret' => $isTest ? $this->test_webhook_secret : $this->live_webhook_secret,
            'cashier.currency' => 'gbp',
            'cashier.currency_locale' => 'en_GB',
        ]);
    }
}
