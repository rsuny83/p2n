<?php

namespace App\Http\Controllers;

use App\Enums\IdentityStatus;
use App\Http\Requests\UpdateProfileStepRequest;
use App\Models\Profile;
use App\Settings\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileBuilderController extends Controller
{
    /**
     * Show one step of the marriage profile, or continue where the member stopped.
     */
    public function edit(Request $request, ?string $step = null): Response|RedirectResponse
    {
        $profile = $request->user()->profile;

        if ($profile === null) {
            return to_route('dashboard');
        }

        if ($step === null) {
            return to_route('profile-builder.edit', $profile->nextStep() ?? array_key_first(Profile::Steps));
        }

        return Inertia::render('ProfileBuilder', [
            'step' => $step,
            'profile' => $profile->only([
                'gender', 'residency', 'maslak', ...Profile::marriageQuestions(), ...array_merge(...array_values(Profile::Steps)),
            ]),
            'summary' => [
                'name' => $request->user()->name,
                'age' => $profile->date_of_birth->age,
                'city' => $profile->city,
            ],
            'photos' => $profile->ownPhotos(),
            'maximumPhotos' => app(SiteSettings::class)->maximum_photos,
            'privacyHints' => config('profile.photo_privacy_hints'),
            'options' => config('profile.options'),
            'marriageQuestions' => config('profile.marriage_questions'),
            'heights' => Profile::heightOptions(),
        ]);
    }

    /**
     * Save one step. The profile goes to the review team once every step is complete.
     */
    public function update(UpdateProfileStepRequest $request, string $step): RedirectResponse
    {
        $profile = $request->user()->profile;
        $profile->fill($request->validated())->saveAndReview();
        $nextStep = $profile->nextStep();

        $steps = array_keys(Profile::Steps);
        $following = $steps[array_search($step, $steps, true) + 1] ?? $nextStep;

        return match (true) {
            $following !== null => to_route('profile-builder.edit', $following),
            $profile->needsIdentityCheck() && $profile->identityCheck?->status !== IdentityStatus::Waiting => to_route('identity-check.show'),
            default => to_route('dashboard'),
        };
    }
}
