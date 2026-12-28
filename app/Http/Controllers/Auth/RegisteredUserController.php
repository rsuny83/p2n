<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register', [
            'genders' => config('profile.options.gender'),
            'cities' => config('profile.cities'),
            'minimumAge' => config('profile.minimum_age'),
            'maximumAge' => config('profile.maximum_age'),
        ]);
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::create($request->safe()->only(['name', 'email', 'password']));
            $user->assignRole('member');

            $user->profile()->make($request->safe()->only(['gender', 'date_of_birth', 'city']))
                ->forceFill(['consented_at' => now()])
                ->save();

            return $user;
        });

        try {
            event(new Registered($user));
        } catch (TransportExceptionInterface $exception) {
            // The account exists. The member can ask for the email again on the next page.
            report($exception);
        }

        Auth::login($user);

        return to_route('profile-builder.edit');
    }
}
