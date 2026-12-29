<?php

namespace App\Http\Controllers;

use App\Enums\MembershipPlan;
use App\Models\Subscription;
use App\Settings\MembershipSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Laravel\Cashier\Http\Controllers\WebhookController;
use Laravel\Cashier\Http\Middleware\VerifyWebhookSignature;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stripe tells us here what happened to a membership: paid, renewed, failed or ended.
 */
class StripeWebhookController extends WebhookController
{
    /**
     * Cashier's constructor reads the signing secret from the config. Ours is in the settings, so it is checked below.
     */
    public function __construct() {}

    public function handleWebhook(Request $request): Response
    {
        app(MembershipSettings::class)->apply();

        // Without a secret anybody could claim to be Stripe.
        abort_if(blank(config('cashier.webhook.secret')), 403);

        return app(VerifyWebhookSignature::class)->handle($request, fn (Request $request): Response => parent::handleWebhook($request));
    }

    /**
     * Store a membership as Stripe has it now.
     *
     * @param  array<string, mixed>  $subscription
     */
    public function sync(array $subscription): void
    {
        try {
            $this->handleCustomerSubscriptionUpdated(['data' => ['object' => $subscription]]);
        } catch (UniqueConstraintViolationException) {
            // Stripe's own message was stored in the same moment.
        }
    }

    protected function handleCustomerSubscriptionCreated(array $payload): Response
    {
        return tap(parent::handleCustomerSubscriptionCreated($payload), fn () => $this->storeDetails($payload['data']['object']));
    }

    protected function handleCustomerSubscriptionUpdated(array $payload): Response
    {
        parent::handleCustomerSubscriptionUpdated($payload);
        $this->storeDetails($payload['data']['object']);

        return $this->successMethod();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function storeDetails(array $data): void
    {
        $item = $data['items']['data'][0];
        $periodEnd = $item['current_period_end'] ?? null;

        Subscription::firstWhere('stripe_id', $data['id'])?->forceFill([
            'plan' => MembershipPlan::tryFrom($data['metadata']['plan'] ?? ''),
            'amount' => $item['price']['unit_amount'] ?? null,
            'renews_at' => $periodEnd === null ? null : Carbon::createFromTimestamp($periodEnd),
            'discount_code_id' => $data['metadata']['discount_code_id'] ?? null,
        ])->save();
    }
}
