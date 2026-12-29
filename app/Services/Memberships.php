<?php

namespace App\Services;

use App\Enums\MembershipPlan;
use App\Http\Controllers\StripeWebhookController;
use App\Models\DiscountCode;
use App\Models\Subscription;
use App\Models\User;
use App\Settings\MembershipSettings;
use Illuminate\Support\Arr;
use Laravel\Cashier\Cashier;
use Stripe\Exception\InvalidRequestException;

/**
 * Paid memberships on top of Laravel Cashier. Card details are only ever typed on Stripe's own page.
 */
class Memberships
{
    private const string TEST_PAYMENT = 'test-payment';

    public function __construct(private MembershipSettings $settings)
    {
        $settings->apply();
    }

    /**
     * The plans on sale, with the price this member pays, first and later.
     *
     * @return list<array<string, mixed>>
     */
    public function offers(int $percentOff = 0): array
    {
        $monthly = $this->settings->priceOf(MembershipPlan::Monthly);

        // Nobody can save compared with a price that is not on sale.
        $isComparable = $this->settings->isShown(MembershipPlan::Monthly);

        return array_map(function (MembershipPlan $plan) use ($percentOff, $monthly, $isComparable): array {
            $price = $this->settings->priceOf($plan);
            $saving = $isComparable ? (int) floor(100 - $price / ($monthly * $plan->months()) * 100) : 0;

            return [
                'plan' => $plan->value,
                'label' => $plan->label(),
                ...Arr::only($this->settings->plans[$plan->value], ['tagline', 'badge', 'features']),
                'isBest' => $this->settings->highlighted_plan === $plan->value,
                'period' => $plan->period(),
                'price' => self::pounds($price),
                'firstPrice' => self::pounds((int) round($price * (100 - $percentOff) / 100)),
                'perMonth' => $plan->months() === 1 ? null : self::pounds((int) round($price / $plan->months())),
                'saving' => max(0, $saving),
            ];
        }, array_values(array_filter(MembershipPlan::cases(), $this->settings->isShown(...))));
    }

    /**
     * The one discount on a first payment: the mosque's or the code's, whichever is higher.
     *
     * @return array{percent: int, reason: string|null, code: DiscountCode|null}
     */
    public function discountFor(User $user, ?DiscountCode $code = null): array
    {
        $none = ['percent' => 0, 'reason' => null, 'code' => null];

        if ($user->subscriptions()->started()->exists()) {
            return $none;
        }

        $mosque = $user->mosquePartner;
        $mosquePercent = $mosque === null ? 0 : $this->settings->mosque_discount;

        return match (true) {
            $code !== null && $code->percent > $mosquePercent => ['percent' => $code->percent, 'reason' => "Code {$code->code}", 'code' => $code],
            $mosquePercent > 0 => ['percent' => $mosquePercent, 'reason' => "A gift for members who joined through {$mosque->name}", 'code' => null],
            default => $none,
        };
    }

    /**
     * Open Stripe's payment page for a plan. Returns its address.
     */
    public function start(User $user, MembershipPlan $plan, ?DiscountCode $code): string
    {
        $user->createOrGetStripeCustomer();
        $this->closeOpenCheckouts($user);

        $discount = $this->discountFor($user, $code);
        $builder = $user->newSubscription('default', $this->stripePrice($plan))->withMetadata(array_filter([
            'plan' => $plan->value,
            'discount_code_id' => $discount['code']?->id,
        ]));

        $price = self::pounds($this->settings->priceOf($plan));

        return $builder->checkout(array_filter([
            'discounts' => $discount['percent'] === 0 ? null : [['coupon' => $this->stripeCoupon($discount['percent'])]],
            // Stripe fills in the braces, so they must stay as they are.
            'success_url' => route('membership.show').'?paid={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('membership.show'),
            'custom_text' => ['submit' => ['message' => "Your membership renews at {$price} every {$plan->period()} until you cancel. You can cancel at any time in your account."]],
        ]))->asStripeCheckoutSession()->url;
    }

    /**
     * Open the membership as soon as the member is back, without waiting for Stripe's own message.
     */
    public function finish(User $user, string $sessionId): void
    {
        $session = Cashier::stripe()->checkout->sessions->retrieve($sessionId, ['expand' => ['subscription']]);

        if ($user->hasStripeId() && $session->customer === $user->stripe_id && $session->subscription !== null) {
            app(StripeWebhookController::class)->sync($session->subscription->toArray());
        }
    }

    /**
     * A pretend payment for the monthly plan with the mosque discount, always with the test key.
     */
    public function startTestPayment(): string
    {
        $this->settings->apply(forceTest: true);
        $percent = $this->settings->mosque_discount;

        return Cashier::stripe()->checkout->sessions->create(array_filter([
            'mode' => 'subscription',
            'line_items' => [['price' => $this->stripePrice(MembershipPlan::Monthly), 'quantity' => 1]],
            'discounts' => $percent === 0 ? null : [['coupon' => $this->stripeCoupon($percent)]],
            'metadata' => ['purpose' => self::TEST_PAYMENT],
            // Stripe fills in the braces, so they must stay as they are.
            'success_url' => route('admin.membership-settings.edit').'/test-payment/{CHECKOUT_SESSION_ID}',
            'cancel_url' => route('admin.membership-settings.edit'),
        ]))->url;
    }

    /**
     * The amount that was paid, or null. The pretend membership ends at once, so it never renews.
     */
    public function finishTestPayment(string $sessionId): ?string
    {
        $this->settings->apply(forceTest: true);
        $session = Cashier::stripe()->checkout->sessions->retrieve($sessionId);

        if (($session->metadata['purpose'] ?? null) !== self::TEST_PAYMENT || $session->payment_status !== 'paid') {
            return null;
        }

        try {
            Cashier::stripe()->subscriptions->cancel($session->subscription);
        } catch (InvalidRequestException) {
            // The page was opened again, and the membership has already ended.
        }

        return self::pounds($session->amount_total);
    }

    /**
     * Take no more payments. What is paid for stays open until its last day. Returns whether there was a membership to stop.
     */
    public function stopRenewal(User $user): bool
    {
        $subscription = $user->subscription();

        if ($subscription === null || $subscription->canceled()) {
            return false;
        }

        $subscription->cancel();

        // Stripe keeps the last day with the items. Without them, use the renewal day we saved.
        if ($subscription->ends_at === null) {
            $subscription->update(['ends_at' => $subscription->renews_at ?? now()]);
        }

        return true;
    }

    /**
     * End every membership at once, so that nobody pays for an account that is gone.
     */
    public function endFor(User $user): void
    {
        $user->subscriptions()->get()
            ->reject(fn (Subscription $subscription): bool => $subscription->ended())
            ->each(fn (Subscription $subscription) => $subscription->cancelNow());
    }

    public static function pounds(int $pence): string
    {
        return '£'.number_format($pence / 100, 2);
    }

    /**
     * An older payment page in another tab must not lead to a second membership.
     */
    private function closeOpenCheckouts(User $user): void
    {
        $sessions = Cashier::stripe()->checkout->sessions;

        foreach ($sessions->all(['customer' => $user->stripe_id, 'status' => 'open'])->data as $session) {
            $sessions->expire($session->id);
        }
    }

    /**
     * Stripe never changes a price, so every new amount gets its own.
     */
    private function stripePrice(MembershipPlan $plan): string
    {
        $amount = $this->settings->priceOf($plan);
        // The name is on the bill, so a new name is a new price too.
        $key = "membership-{$plan->value}-{$amount}-".substr(md5($plan->label()), 0, 8);
        $prices = Cashier::stripe()->prices;

        return ($prices->all(['lookup_keys' => [$key], 'active' => true, 'limit' => 1])->data[0] ?? $prices->create([
            'currency' => 'gbp',
            'unit_amount' => $amount,
            'recurring' => ['interval' => 'month', 'interval_count' => $plan->months()],
            'lookup_key' => $key,
            'product_data' => ['name' => config('app.name')." membership, {$plan->label()}"],
        ]))->id;
    }

    private function stripeCoupon(int $percent): string
    {
        $id = "first-payment-{$percent}-off";

        try {
            Cashier::stripe()->coupons->create([
                'id' => $id,
                'percent_off' => $percent,
                'duration' => 'once',
                'name' => "{$percent}% off your first payment",
            ]);
        } catch (InvalidRequestException $exception) {
            if ($exception->getStripeCode() !== 'resource_already_exists') {
                throw $exception;
            }
        }

        return $id;
    }
}
