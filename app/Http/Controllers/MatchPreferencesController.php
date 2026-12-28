<?php

namespace App\Http\Controllers;

use App\Http\Requests\MatchFiltersRequest;
use App\Models\Profile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;

class MatchPreferencesController extends Controller
{
    /**
     * Save what the member looks for. The match scores follow it.
     */
    public function update(MatchFiltersRequest $request): RedirectResponse
    {
        $wishes = Arr::except($request->filters(), 'keyword');

        // Not a change to the profile itself, so an open review stays valid.
        Profile::withoutTimestamps(fn (): bool => $request->user()->profile->update(['preferences' => $wishes ?: null]));

        return back();
    }
}
