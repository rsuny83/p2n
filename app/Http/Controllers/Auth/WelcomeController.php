<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The first password of somebody who joined on paper.
 */
class WelcomeController extends Controller
{
    public const int DaysOpen = 14;

    /**
     * Contains a print of the current password, so that the link stops working once a new one is chosen.
     */
    public static function urlFor(User $user): string
    {
        return URL::temporarySignedRoute('welcome', now()->addDays(self::DaysOpen), ['user' => $user->id, 'key' => self::keyFor($user)]);
    }

    public function create(Request $request, User $user): Response|RedirectResponse
    {
        if (! $this->isOpen($request, $user)) {
            return $this->expired();
        }

        return Inertia::render('Auth/Welcome', ['firstName' => $user->firstName(), 'email' => $user->email, 'url' => $request->fullUrl()]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        if (! $this->isOpen($request, $user)) {
            return $this->expired();
        }

        $request->validate(['password' => ['required', 'confirmed', Password::defaults()]]);

        // The link came by email, so the address is theirs.
        $user->forceFill([
            'password' => $request->input('password'),
            'remember_token' => Str::random(60),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        Auth::login($user);
        $request->session()->regenerate();

        return to_route($user->profile?->nextStep() === null ? 'dashboard' : 'profile-builder.edit');
    }

    private static function keyFor(User $user): string
    {
        return hash_hmac('sha256', $user->password, config('app.key'));
    }

    private function isOpen(Request $request, User $user): bool
    {
        return $request->hasValidSignature() && hash_equals(self::keyFor($user), $request->string('key')->toString());
    }

    private function expired(): RedirectResponse
    {
        return to_route('password.request')->with('status', 'This link was already used or is too old. Type your email address to get a new one.');
    }
}
