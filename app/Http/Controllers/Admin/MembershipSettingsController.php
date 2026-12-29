<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MembershipPlan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMembershipSettingsRequest;
use App\Models\Subscription;
use App\Models\User;
use App\Settings\MembershipSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Cashier\Cashier;
use Stripe\Exception\ApiErrorException;

class MembershipSettingsController extends Controller
{
    public function edit(MembershipSettings $settings): Response
    {
        return Inertia::render('Admin/MembershipSettings', [
            'settings' => [
                'is_required' => $settings->is_required,
                'mosque_discount' => $settings->mosque_discount,
                'free_matches' => $settings->free_matches,
                'stripe_mode' => $settings->stripe_mode,
                ...collect(MembershipPlan::cases())->mapWithKeys(fn (MembershipPlan $plan): array => [
                    "{$plan->value}_price" => number_format($settings->priceOf($plan) / 100, 2, '.', ''),
                ]),
                ...Arr::only($settings->toArray(), ['highlighted_plan', 'page_title', 'page_intro', 'page_note', 'guest_button']),
                // The form shows a list as lines of text.
                'free_features' => implode("\n", $settings->free_features),
                'full_features' => implode("\n", $settings->full_features),
                'plans' => collect($settings->plans)->map(fn (array $plan): array => [...$plan, 'features' => implode("\n", $plan['features'])]),
            ],
            'periods' => collect(MembershipPlan::cases())->mapWithKeys(fn (MembershipPlan $plan): array => [$plan->value => $plan->period()]),
            'saved' => collect(MembershipSettings::encrypted())->mapWithKeys(fn (string $key): array => [$key => filled($settings->$key)]),
            'webhookUrl' => route('stripe.webhook'),
            'status' => session('status'),
        ]);
    }

    public function update(UpdateMembershipSettingsRequest $request, MembershipSettings $settings): RedirectResponse
    {
        $this->guardMode($settings, $request->validated('stripe_mode'));

        foreach (['test_secret', 'live_secret'] as $key) {
            if (filled($request->validated($key))) {
                $this->checkKey($key, $request->validated($key));
            }
        }

        // An empty field keeps the key that is saved.
        $settings->fill(array_filter($request->safe()->only(MembershipSettings::encrypted()), filled(...)));

        foreach (MembershipPlan::cases() as $plan) {
            $settings->{"{$plan->value}_price"} = (int) round($request->validated("{$plan->value}_price") * 100);
        }

        $wasTest = $settings->isTest();
        $settings->fill($request->safe()->except([...MembershipSettings::encrypted(), 'monthly_price', 'half_yearly_price', 'yearly_price']))->save();

        if ($wasTest && ! $settings->isTest()) {
            $this->removeTestMemberships();
        }

        return back()->with('status', match (true) {
            ! $settings->is_required => 'Saved. Payments are closed, so every member can use everything for free.',
            $settings->isTest() => 'Saved. Payments are open in test mode, so no real money moves.',
            default => 'Saved. Payments are open.',
        });
    }

    private function guardMode(MembershipSettings $settings, string $mode): void
    {
        if (! $settings->isTest() && $mode === 'test' && Subscription::query()->notCanceled()->exists()) {
            throw ValidationException::withMessages(['stripe_mode' => 'Members already pay with the live key. Test mode would cut them off. You can still try a test payment below.']);
        }
    }

    /**
     * Ask Stripe about a new key before it is saved.
     */
    private function checkKey(string $field, string $key): void
    {
        try {
            Cashier::stripe(['api_key' => $key])->balance->retrieve();
        } catch (ApiErrorException $exception) {
            throw ValidationException::withMessages([$field => 'Stripe did not accept this key: '.$exception->getMessage()]);
        }
    }

    /**
     * Customers and memberships from test mode do not exist in the live account.
     */
    private function removeTestMemberships(): void
    {
        DB::transaction(function (): void {
            Subscription::query()->get()->each(function (Subscription $subscription): void {
                $subscription->items()->delete();
                $subscription->delete();
            });
            User::whereNotNull('stripe_id')->update(['stripe_id' => null, 'pm_type' => null, 'pm_last_four' => null]);
        });
    }
}
