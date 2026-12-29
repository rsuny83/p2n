<?php

namespace App\Http\Controllers;

use App\Enums\MembershipPlan;
use App\Enums\ProfileStatus;
use App\Models\DiscountCode;
use App\Services\Memberships;
use App\Settings\MembershipSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * The member's own membership: choose, pay, cancel and continue.
 */
class MembershipController extends Controller
{
    public function __construct(private Memberships $memberships, private MembershipSettings $settings) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($request->filled('paid')) {
            $this->memberships->finish($user, $request->string('paid')->limit(255, '')->toString());

            return to_route('membership.show')->with('status', $user->refresh()->subscribed()
                ? 'Payment received, alhamdulillah. Your membership is open.'
                : 'Your payment is being processed. Your membership opens as soon as Stripe confirms it.');
        }

        $typedCode = $request->string('code')->limit(30, '')->toString();
        $code = $typedCode === '' ? null : DiscountCode::usable($typedCode);
        $discount = $this->memberships->discountFor($user, $code);
        $subscription = $user->subscription();

        return Inertia::render('Membership/Show', [
            'isOpen' => $this->settings->is_required,
            'isApproved' => $user->profile?->status === ProfileStatus::Approved,
            'current' => $subscription === null || $subscription->ended() || $subscription->incomplete() ? null : [
                'label' => $subscription->plan?->label() ?? 'Membership',
                'period' => $subscription->plan?->period(),
                'price' => $subscription->amount === null ? null : Memberships::pounds($subscription->amount),
                'renewsAt' => $subscription->renews_at,
                'endsAt' => $subscription->ends_at,
                'hasPaymentProblem' => ! $subscription->valid(),
            ],
            'offers' => $this->memberships->offers($discount['percent']),
            'discount' => $discount['percent'] === 0 ? null : ['percent' => $discount['percent'], 'reason' => $discount['reason']],
            'code' => [
                'typed' => $typedCode,
                'problem' => match (true) {
                    $typedCode === '' || $discount['code'] !== null => null,
                    $code === null => 'This code does not work. Please check the spelling, or whether it has expired.',
                    $discount['percent'] > 0 => 'You already have an equal or better discount.',
                    default => 'Discount codes are for a first membership.',
                },
            ],
            'freeMatches' => $this->settings->free_matches,
            'status' => session('status'),
        ]);
    }

    /**
     * On to Stripe's payment page.
     */
    public function store(Request $request): HttpResponse
    {
        $user = $request->user();
        $answers = $request->validate([
            'plan' => ['required', Rule::enum(MembershipPlan::class)],
            'code' => ['nullable', 'string', 'max:30'],
        ]);

        $problem = match (true) {
            ! $this->settings->is_required => 'Payments are not open yet.',
            $user->profile?->status !== ProfileStatus::Approved => 'You can become a full member as soon as our team has approved your profile.',
            $user->subscriptions()->get()->contains(fn ($subscription): bool => ! $subscription->ended() && ! $subscription->incomplete()) => 'You already have a membership.',
            default => null,
        };

        if ($problem !== null) {
            throw ValidationException::withMessages(['payment' => $problem]);
        }

        $code = filled($answers['code'] ?? null) ? DiscountCode::usable($answers['code']) : null;

        // Nobody should pay more than the page before promised.
        if (filled($answers['code'] ?? null) && $code === null) {
            throw ValidationException::withMessages(['payment' => 'Your code does not work any more. Please remove it to see the current price.']);
        }

        return Inertia::location($this->memberships->start($user, MembershipPlan::from($answers['plan']), $code));
    }

    /**
     * Continue a cancelled membership that has not ended yet.
     */
    public function update(Request $request): RedirectResponse
    {
        $subscription = $request->user()->subscription();

        if ($subscription?->onGracePeriod()) {
            $subscription->resume();
        }

        return back()->with('status', 'Your membership continues, alhamdulillah.');
    }

    /**
     * Stop the renewal. What is paid for stays open until its last day.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $subscription = $request->user()->subscription();

        if ($subscription !== null && ! $subscription->canceled()) {
            $subscription->cancel();

            // Stripe keeps the last day with the items. Without them, use the renewal day we saved.
            if ($subscription->ends_at === null) {
                $subscription->update(['ends_at' => $subscription->renews_at ?? now()]);
            }
        }

        return back()->with('status', $subscription?->ends_at === null
            ? 'You have no membership to cancel.'
            : "Cancelled. No more payments will be taken, and your membership stays open until {$subscription->ends_at->format('j F Y')}.");
    }
}
