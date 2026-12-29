<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FindsMembers;
use App\Models\Profile;
use App\Services\Connections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Two people of whom one blocked the other do not find, see or write to each other.
 */
class BlockController extends Controller
{
    use FindsMembers;

    public function store(Request $request, int $profile): RedirectResponse
    {
        $user = $request->user();
        $connections = new Connections($user);
        $member = $this->knownMember($request, $profile, $connections);

        $connections->change($member, function () use ($user, $member): void {
            $user->unfavorite($member->user);
            $member->user->unfavorite($user);
            $user->blockFriend($member->user);
            $user->forgetNoticesAbout($member->user);
            $member->user->forgetNoticesAbout($user);
        });

        return to_route('members.index')->with('status', "{$member->user->firstName()} is blocked. You no longer see each other. You can undo it in your settings.");
    }

    public function destroy(Request $request, int $profile): RedirectResponse
    {
        $user = $request->user();
        $member = Profile::with('user')->findOrFail($profile);

        if ($user->hasBlocked($member->user)) {
            (new Connections($user))->change($member, fn () => $user->unblockFriend($member->user));
        }

        return back();
    }
}
