<?php

namespace App\Http\Controllers;

use App\Enums\IdentityKind;
use App\Enums\IdentityStatus;
use App\Enums\ProfileStatus;
use App\Models\IdentityCheck;
use App\Models\Profile;
use App\Settings\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where a member shows that they are who they say.
 */
class IdentityCheckController extends Controller
{
    public function show(Request $request, SiteSettings $site): Response|RedirectResponse
    {
        $profile = $this->profile($request, $site);

        if ($profile->nextStep() !== null) {
            return to_route('profile-builder.edit');
        }

        return Inertia::render('IdentityCheck', [
            'check' => $profile->identityCheck?->only(['kind', 'status', 'note']),
            'kinds' => collect(IdentityKind::cases())->mapWithKeys(fn (IdentityKind $kind): array => [$kind->value => $kind->label()]),
            'code' => $profile->identityCode(),
            'status' => session('status'),
        ]);
    }

    public function store(Request $request, SiteSettings $site): RedirectResponse
    {
        $profile = $this->profile($request, $site);
        abort_if($profile->nextStep() !== null || $profile->identityCheck?->status === IdentityStatus::Accepted, 403);

        $answers = $request->validate([
            'kind' => ['required', Rule::enum(IdentityKind::class)],
            'picture' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:min_width=400,min_height=300,max_width=8000,max_height=8000'],
        ], [
            'kind.required' => 'Please choose one.',
            'picture.required' => 'Please add the picture.',
            'picture.max' => 'This picture is too large. Please choose one under 8 MB.',
            'picture.dimensions' => 'This picture is too small to read. Please take it again, a little closer.',
            'picture.*' => 'Please choose a JPG, PNG or WebP picture.',
        ]);

        $isAskedAgain = $profile->identityCheck?->status === IdentityStatus::Rejected;
        $wasWaiting = $profile->identityCheck?->status === IdentityStatus::Waiting;
        IdentityCheck::send($profile, IdentityKind::from($answers['kind']), $request->file('picture'));

        // The team sent both back together, so the new picture also brings the profile back to its list.
        if ($isAskedAgain && $profile->status === ProfileStatus::Rejected) {
            $profile->sendForReview()->save();
        }

        if (! $wasWaiting && $profile->status === ProfileStatus::Pending) {
            $profile->unsetRelation('identityCheck')->alertTeam();
        }

        return to_route('identity-check.show')->with('status', 'Received. Our team looks at it together with your profile.');
    }

    private function profile(Request $request, SiteSettings $site): Profile
    {
        $profile = $request->user()->profile;
        abort_unless($profile !== null && ($site->require_identity_check || $profile->identityCheck !== null), 404);

        return $profile;
    }
}
