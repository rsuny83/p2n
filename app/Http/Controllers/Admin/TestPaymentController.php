<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Memberships;
use App\Settings\MembershipSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Stripe\Exception\ApiErrorException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets the super admin walk through a payment with the test key, also while payments are closed.
 */
class TestPaymentController extends Controller
{
    public function __construct(private Memberships $memberships) {}

    public function store(MembershipSettings $settings): Response
    {
        if (blank($settings->test_secret)) {
            throw ValidationException::withMessages(['test_payment' => 'Save your test key first.']);
        }

        try {
            return Inertia::location($this->memberships->startTestPayment());
        } catch (ApiErrorException $exception) {
            throw ValidationException::withMessages(['test_payment' => 'Stripe refused the test payment: '.$exception->getMessage()]);
        }
    }

    /**
     * Back from Stripe's page.
     */
    public function show(string $session): RedirectResponse
    {
        try {
            $paid = $this->memberships->finishTestPayment($session);
        } catch (ApiErrorException $exception) {
            return to_route('admin.membership-settings.edit')->withErrors(['test_payment' => 'Stripe could not confirm the test payment: '.$exception->getMessage()]);
        }

        return $paid === null
            ? to_route('admin.membership-settings.edit')->withErrors(['test_payment' => 'The test payment was not completed.'])
            : to_route('admin.membership-settings.edit')->with('status', "It works: Stripe received a test payment of {$paid}. The test membership is cancelled again, and no real money moved.");
    }
}
