<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MembershipPlan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMembershipSettingsRequest;
use App\Models\Subscription;
use App\Models\User;
use App\Settings\MembershipSettings;
use Illuminate\Http\RedirectResponse;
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
                ...collect(MembershipPlan::cases())->mapWithKeys(fn (MembershipPlan $plan): array => [
                    "{$plan->value}_price" => number_format($settings->priceOf($plan) / 100, 2, '.', ''),
                ]),
            ],
            'hasSecret' => filled($settings->stripe_secret),
            'hasWebhookSecret' => filled($settings->stripe_webhook_secret),
            'isTest' => $settings->isTest(),
            'webhookUrl' => route('stripe.webhook'),
            'status' => session('status'),
        ]);
    }

    public function update(UpdateMembershipSettingsRequest $request, MembershipSettings $settings): RedirectResponse
    {
        $secret = $request->validated('stripe_secret');

        if (filled($secret)) {
            $this->useAccount($settings, $secret);
        }

        if (filled($request->validated('stripe_webhook_secret'))) {
            $settings->stripe_webhook_secret = $request->validated('stripe_webhook_secret');
        }

        foreach (MembershipPlan::cases() as $plan) {
            $settings->{"{$plan->value}_price"} = (int) round($request->validated("{$plan->value}_price") * 100);
        }

        $settings->fill($request->safe()->only('is_required', 'mosque_discount', 'free_matches'))->save();

        return back()->with('status', match (true) {
            ! $settings->is_required => 'Saved. Payments are closed, so every member can use everything for free.',
            $settings->isTest() => 'Saved. Payments are open in test mode, so no real money moves.',
            default => 'Saved. Payments are open.',
        });
    }

    /**
     * Check a new key with Stripe before it replaces the old one.
     */
    private function useAccount(MembershipSettings $settings, string $secret): void
    {
        $wasTest = $settings->isTest();
        $isTest = str_contains($secret, '_test_');

        if (! $wasTest && $isTest && Subscription::query()->notCanceled()->exists()) {
            throw ValidationException::withMessages(['stripe_secret' => 'Members already pay with the live key. A test key would cut them off.']);
        }

        try {
            Cashier::stripe(['api_key' => $secret])->balance->retrieve();
        } catch (ApiErrorException $exception) {
            throw ValidationException::withMessages(['stripe_secret' => 'Stripe did not accept this key: '.$exception->getMessage()]);
        }

        if ($wasTest && ! $isTest) {
            // Customers and memberships from test mode do not exist in the live account.
            DB::transaction(function (): void {
                Subscription::query()->get()->each(function (Subscription $subscription): void {
                    $subscription->items()->delete();
                    $subscription->delete();
                });
                User::whereNotNull('stripe_id')->update(['stripe_id' => null, 'pm_type' => null, 'pm_last_four' => null]);
            });
        }

        $settings->stripe_secret = $secret;
    }
}
