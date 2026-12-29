<?php

namespace App\Http\Controllers;

use App\Enums\MembershipPlan;
use App\Enums\ProfileStatus;
use App\Models\Subscription;
use App\Notifications\MembershipNews;
use App\Notifications\TeamAlert;
use App\Settings\MembershipSettings;
use Closure;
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
        return $this->tellNews($payload, fn (): Response => tap(parent::handleCustomerSubscriptionCreated($payload), fn () => $this->storeDetails($payload['data']['object'])));
    }

    protected function handleCustomerSubscriptionUpdated(array $payload): Response
    {
        return $this->tellNews($payload, function () use ($payload): Response {
            parent::handleCustomerSubscriptionUpdated($payload);
            $this->storeDetails($payload['data']['object']);

            return $this->successMethod();
        });
    }

    protected function handleCustomerSubscriptionDeleted(array $payload): Response
    {
        $subscription = Subscription::with('user.profile')->firstWhere('stripe_id', $payload['data']['object']['id']);
        $isNews = $subscription !== null && ! $subscription->ended();
        $response = parent::handleCustomerSubscriptionDeleted($payload);

        if ($isNews && $subscription->user?->profile?->status !== ProfileStatus::Suspended) {
            $subscription->user?->notifyLater(MembershipNews::ended());
        }

        return $response;
    }

    /**
     * Compare the membership before and after a message of Stripe, and tell the member what is new. Stripe repeats itself, we do not.
     *
     * @param  array<string, mixed>  $payload
     * @param  Closure(): Response  $handle
     */
    private function tellNews(array $payload, Closure $handle): Response
    {
        $stripeId = $payload['data']['object']['id'];
        $before = Subscription::firstWhere('stripe_id', $stripeId);
        $response = $handle();
        $after = Subscription::with('user')->firstWhere('stripe_id', $stripeId);

        $news = match (true) {
            $after === null => null,
            $after->stripe_status === 'active' && in_array($before?->stripe_status, [null, 'incomplete'], true) => MembershipNews::started($after),
            $after->stripe_status === 'past_due' && $before?->stripe_status !== 'past_due' => MembershipNews::paymentFailed(),
            $after->onGracePeriod() && $before !== null && $before->ends_at === null => MembershipNews::cancelled($after),
            default => null,
        };

        if ($news !== null) {
            $after->user?->notifyLater($news);
        }

        if ($after?->user !== null && $after->stripe_status === 'active' && in_array($before?->stripe_status, [null, 'incomplete'], true)) {
            TeamAlert::membershipStarted($after->user, $after->plan?->label() ?? 'Membership')->send();
        }

        return $response;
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
