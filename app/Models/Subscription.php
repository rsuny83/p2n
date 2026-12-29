<?php

namespace App\Models;

use App\Enums\MembershipPlan;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Cashier\Subscription as CashierSubscription;

/**
 * The membership of one member, kept up to date by Stripe.
 */
class Subscription extends CashierSubscription
{
    /**
     * Only those that were paid for at least once.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function started(Builder $query): void
    {
        $query->whereNotIn('stripe_status', ['incomplete', 'incomplete_expired']);
    }

    /**
     * @return BelongsTo<DiscountCode, $this>
     */
    public function discountCode(): BelongsTo
    {
        return $this->belongsTo(DiscountCode::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['plan' => MembershipPlan::class, 'renews_at' => 'datetime'];
    }
}
