<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePaperRegistrationRequest;
use App\Models\MosquePartner;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\PaperRegistrationEntered;
use App\Services\QrCode;
use App\Settings\LeafletSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * For people who join on paper in their mosque: the form to print, and the page to type it in.
 */
class PaperRegistrationController extends Controller
{
    public function show(LeafletSettings $settings, ?MosquePartner $mosque = null): View
    {
        return view('pages.registration-form', [
            'mosque' => $mosque,
            'settings' => $settings,
            'options' => config('profile.options'),
            'qrCode' => QrCode::inlineSvg($mosque?->joinUrl() ?? route('register')),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Admin/PaperRegistration', [
            'mosques' => MosquePartner::orderBy('name')->get(['id', 'name', 'city']),
            'chosen' => $request->integer('mosque') ?: null,
            'options' => config('profile.options'),
            'marriageQuestions' => config('profile.marriage_questions'),
            'heights' => Profile::heightOptions(),
            'cities' => config('profile.cities'),
            'ages' => [config('profile.minimum_age'), config('profile.maximum_age')],
            'privacyHints' => config('profile.photo_privacy_hints'),
            'status' => session('status'),
        ]);
    }

    public function store(StorePaperRegistrationRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            // Nobody knows this password. The member chooses one with the link in the email.
            $user = User::make([...$request->safe()->only(['name', 'email']), 'password' => Str::random(40)]);
            $user->forceFill([
                'mosque_partner_id' => $request->validated('mosque_partner_id'),
                'registered_by' => $request->user()->id,
            ])->save();
            $user->assignRole('member');

            $user->profile()->make(Arr::except($request->validated(), ['name', 'email', 'consent', 'mosque_partner_id']))
                ->forceFill(['consented_at' => now()])
                ->saveAndReview();

            return $user;
        });

        $message = $user->profile->nextStep() === null
            ? "{$user->name} is registered and waits under Reviews."
            : "{$user->name} is registered. Some answers are missing, so the profile comes to you when they are complete.";

        try {
            $user->notify(new PaperRegistrationEntered);
        } catch (TransportExceptionInterface $exception) {
            report($exception);
            $message .= ' The email could not be sent. Check the email settings, then ask them to use "Forgot password" on the login page.';
        }

        return to_route('admin.paper-registrations.create', array_filter(['mosque' => $user->mosque_partner_id]))->with('status', $message);
    }
}
