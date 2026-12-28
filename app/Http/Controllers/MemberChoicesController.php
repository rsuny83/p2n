<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MemberChoicesController extends Controller
{
    /**
     * The switches in the settings: take a break from the search, and which emails to get.
     */
    public function update(Request $request): RedirectResponse
    {
        $profile = $request->user()->profile ?? abort(404);
        $choices = $request->validate([
            'is_visible' => ['sometimes', 'required', 'boolean'],
            'email_interests' => ['sometimes', 'required', 'boolean'],
            'email_messages' => ['sometimes', 'required', 'boolean'],
        ]);

        // Not a change to the profile itself, so an open review stays valid.
        Profile::withoutTimestamps(fn (): bool => $profile->forceFill($choices)->save());

        return back();
    }
}
