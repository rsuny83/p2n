<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SuggestionController extends Controller
{
    /**
     * "Not for me". The other person does not hear about it.
     */
    public function destroy(Request $request, int $profile): RedirectResponse
    {
        $suggestion = $request->user()->profile->suggestions()->with('suggestedProfile.user')->where('suggested_profile_id', $profile)->firstOrFail();
        $suggestion->forceFill(['dismissed_at' => now()])->save();

        return back()->with('status', "We will not suggest {$suggestion->suggestedProfile->user->firstName()} again. Thank you for telling us.");
    }
}
