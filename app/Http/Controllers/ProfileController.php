<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\AccountNotice;
use App\Services\Memberships;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        $profile = $request->user()->profile;

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
            'profile' => $profile === null ? null : [
                'isVisible' => $profile->is_visible,
                'emailInterests' => $profile->email_interests,
                'emailMessages' => $profile->email_messages,
                'blocked' => Profile::with('user')
                    ->whereIn('user_id', $request->user()->getBlockedFriendshipsByCurrentUser()->pluck('recipient_id'))
                    ->get()
                    ->map(fn (Profile $member): array => ['id' => $member->id, 'firstName' => $member->user->firstName()]),
                'photoPrivacy' => config("profile.options.photo_privacy.{$profile->photo_privacy}"),
            ],
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user()->fill($request->validated());
        $oldEmail = $user->getOriginal('email');
        $hasNewEmail = $user->isDirty('email');

        if ($hasNewEmail) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($hasNewEmail) {
            $notice = AccountNotice::emailChanged($user->email);

            // The old address hears of it too, in case it was somebody else.
            User::sendLater(fn () => Notification::route('mail', $oldEmail)->notify($notice));
            User::sendLater(fn () => $user->sendEmailVerificationNotification());
            $user->notifyLater((clone $notice)->emailOnlyIf(false));
        }

        return Redirect::route('profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request, Memberships $memberships): HttpResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // First, because the account must stay when Stripe cannot be reached.
        $memberships->endFor($user);

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Inertia::location(route('home'));
    }
}
