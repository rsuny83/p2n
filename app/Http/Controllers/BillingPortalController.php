<?php

namespace App\Http\Controllers;

use App\Services\Memberships;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BillingPortalController extends Controller
{
    /**
     * Stripe's page where a member changes the card and downloads invoices.
     */
    public function __invoke(Request $request, Memberships $memberships): RedirectResponse
    {
        return $request->user()->hasStripeId()
            ? $request->user()->redirectToBillingPortal(route('membership.show'))
            : to_route('membership.show');
    }
}
