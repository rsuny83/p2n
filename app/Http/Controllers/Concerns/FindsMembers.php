<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\InterestStatus;
use App\Models\Profile;
use App\Services\Connections;
use Illuminate\Http\Request;

trait FindsMembers
{
    /**
     * Somebody the logged-in member can find in the search.
     */
    private function visibleMember(Request $request, int $profile): Profile
    {
        return Profile::visibleTo($request->user()->profile)->with(['user', 'media'])->findOrFail($profile);
    }

    /**
     * Somebody the member can find, or already has contact with. That stays so while a profile is hidden or in review.
     */
    private function knownMember(Request $request, int $profile, Connections $connections): Profile
    {
        $member = Profile::with(['user', 'media'])->findOrFail($profile);
        $status = $connections->statusWith($member);

        return $status === InterestStatus::None || $status === InterestStatus::Blocked
            ? $this->visibleMember($request, $profile)
            : $member;
    }
}
