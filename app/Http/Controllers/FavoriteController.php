<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FindsMembers;
use App\Models\Profile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Saved members. Nobody hears about it.
 */
class FavoriteController extends Controller
{
    use FindsMembers;

    public function store(Request $request, int $profile): RedirectResponse
    {
        $request->user()->favorite($this->visibleMember($request, $profile)->user);

        return back();
    }

    public function destroy(Request $request, int $profile): RedirectResponse
    {
        $request->user()->unfavorite(Profile::with('user')->findOrFail($profile)->user);

        return back();
    }
}
