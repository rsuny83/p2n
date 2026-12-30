<?php

namespace App\Http\Controllers;

use App\Enums\ProfileStatus;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Profile;
use App\Settings\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MyProfileController extends Controller
{
    /**
     * The member's own profile. Unfinished ones continue in the steps instead.
     */
    public function show(Request $request): Response|RedirectResponse
    {
        $profile = $request->user()->profile;

        if ($profile?->nextStep() !== null || $profile === null) {
            return to_route('profile-builder.edit');
        }

        return Inertia::render('MyProfile/Show', [
            'profile' => [
                'firstName' => $request->user()->firstName(),
                'gender' => $profile->gender,
                'age' => $profile->date_of_birth->age,
                'city' => $profile->city,
                'occupation' => $profile->occupation,
                'status' => $profile->status,
                'isVisible' => $profile->is_visible,
                'rejectionReason' => $profile->rejection_reason,
                'aboutMe' => $profile->about_me,
                'lookingFor' => $profile->looking_for,
                'photoPrivacy' => config("profile.options.photo_privacy.{$profile->photo_privacy}"),
            ],
            'photos' => $profile->ownPhotos(),
            'answers' => $profile->answers(),
            'strength' => $profile->strength(),
            'status' => session('status'),
        ]);
    }

    /**
     * All questions on one page, filled with the saved answers.
     */
    public function edit(Request $request, SiteSettings $site): Response|RedirectResponse
    {
        $profile = $request->user()->profile;

        if ($profile?->nextStep() !== null || $profile === null) {
            return to_route('profile-builder.edit');
        }

        return Inertia::render('MyProfile/Edit', [
            'profile' => [
                ...$profile->only(['gender', 'city', 'residency', 'maslak', ...Profile::marriageQuestions(), ...array_merge(...array_values(Profile::Steps))]),
                'date_of_birth' => $profile->date_of_birth->toDateString(),
            ],
            'photos' => $profile->ownPhotos(),
            'maximumPhotos' => $site->maximum_photos,
            'privacyHints' => config('profile.photo_privacy_hints'),
            'options' => config('profile.options'),
            'marriageQuestions' => config('profile.marriage_questions'),
            'heights' => Profile::heightOptions(),
            'cities' => config('profile.cities'),
            'ages' => [config('profile.minimum_age'), config('profile.maximum_age')],
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $profile = $request->user()->profile;
        $profile->fill($request->validated())->saveAndReview();

        return to_route('my-profile.show')->with('status', $profile->status === ProfileStatus::Pending
            ? 'Saved. Our team reads it before other members see it.'
            : 'Saved.');
    }
}
