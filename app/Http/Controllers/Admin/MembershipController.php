<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MembershipPlan;
use App\Http\Controllers\Controller;
use App\Models\DiscountCode;
use App\Models\Subscription;
use App\Services\Memberships;
use App\Settings\MembershipSettings;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Who pays, and the discount codes.
 */
class MembershipController extends Controller
{
    public function __invoke(MembershipSettings $settings): Response
    {
        $perPlan = Subscription::query()->active()->toBase()->groupBy('plan')->selectRaw('plan, count(*) as total')->pluck('total', 'plan');

        return Inertia::render('Admin/Memberships/Index', [
            'isOpen' => $settings->is_required,
            'isTest' => $settings->isTest(),
            'figures' => [
                'active' => (int) $perPlan->sum(),
                'plans' => collect(MembershipPlan::cases())->map(fn (MembershipPlan $plan): array => [
                    'label' => $plan->label(),
                    'count' => (int) $perPlan->get($plan->value, 0),
                ]),
                'ending' => Subscription::query()->onGracePeriod()->count(),
                'failed' => Subscription::query()->pastDue()->count(),
            ],
            'codes' => DiscountCode::withCount(['subscriptions' => fn ($query) => $query->started()])->latest('id')->get()
                ->map(fn (DiscountCode $code): array => [
                    ...$code->only('id', 'code', 'percent', 'is_active', 'maximum_uses'),
                    'last_day' => $code->last_day?->toDateString(),
                    'uses' => $code->subscriptions_count,
                    'problem' => $code->problem(),
                ]),
            'memberships' => Subscription::started()->with(['owner.mosquePartner', 'discountCode'])->latest('id')->paginate(15)
                ->through(fn (Subscription $subscription): array => [
                    'id' => $subscription->id,
                    'name' => $subscription->owner?->name,
                    'plan' => $subscription->plan?->label(),
                    'price' => $subscription->amount === null ? null : Memberships::pounds($subscription->amount),
                    'through' => $subscription->owner?->mosquePartner?->name ?? $subscription->discountCode?->code,
                    'since' => $subscription->created_at,
                    'date' => $subscription->ends_at ?? $subscription->renews_at,
                    'state' => match (true) {
                        $subscription->ended() => 'ended',
                        $subscription->onGracePeriod() => 'ending',
                        $subscription->active() => 'active',
                        default => 'failed',
                    },
                ]),
            'status' => session('status'),
        ]);
    }
}
