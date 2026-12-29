<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProfileStatus;
use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Notifications\AccountDecision;
use App\Services\Memberships;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Everybody who registered, whatever state their profile is in.
 */
class MemberController extends Controller
{
    public function __construct(private Memberships $memberships) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->limit(60, '')->toString();
        $members = Profile::query()->when($search !== '', fn ($query) => $query->matchingForTeam($search));
        $counts = $members->clone()->toBase()->groupBy('status')->selectRaw('status, count(*) as total')->pluck('total', 'status');
        $show = ProfileStatus::tryFrom($request->string('show')->toString());
        $mayModeratePhotos = $request->user()->can('moderate photos');

        return Inertia::render('Admin/Members/Index', [
            'search' => $search ?: null,
            'show' => $show?->value ?? 'all',
            'counts' => [
                'all' => (int) $counts->sum(),
                ...collect(ProfileStatus::cases())->mapWithKeys(fn (ProfileStatus $status): array => [$status->value => (int) $counts->get($status->value, 0)]),
            ],
            'reasons' => config('profile.removal_reasons'),
            'members' => $members->when($show !== null, fn ($query) => $query->where('status', $show))
                ->with(['user.mosquePartner', 'user.roles', 'user.subscriptions', 'media'])
                ->latest('id')->paginate(18)->withQueryString()
                ->through(fn (Profile $profile): array => [
                    'id' => $profile->id,
                    'name' => $profile->user->name,
                    'email' => $profile->user->email,
                    'emailVerified' => $profile->user->hasVerifiedEmail(),
                    'gender' => $profile->gender,
                    'age' => $profile->date_of_birth->age,
                    'city' => $profile->city,
                    'status' => $profile->status,
                    'joinedAt' => $profile->user->created_at,
                    'mosque' => $profile->user->mosquePartner?->name,
                    'isPaying' => $profile->user->subscribed(),
                    'suspensionReason' => $profile->suspension_reason,
                    'photoUrl' => $mayModeratePhotos ? $profile->ownPhotoUrl() : null,
                    'isTeam' => $this->isTeam($profile),
                ]),
            'status' => session('status'),
        ]);
    }

    /**
     * Suspend an account or open it again.
     */
    public function update(Request $request, Profile $profile): RedirectResponse
    {
        abort_if($this->isTeam($profile), 403);
        $isSuspending = $request->validate(['is_suspended' => ['required', 'boolean']])['is_suspended'];

        if ((bool) $isSuspending === ($profile->status === ProfileStatus::Suspended)) {
            return back();
        }

        if (! $isSuspending) {
            $profile->forceFill([
                'status' => $profile->status_before_suspension,
                'suspended_at' => null,
                'suspension_reason' => null,
                'status_before_suspension' => null,
            ])->save();
            $profile->user->notifyLater(AccountDecision::restored());

            return back()->with('status', "The account of {$profile->user->name} is open again.");
        }

        [$reason, $note] = $this->reason($request);
        $hadMembership = $this->memberships->stopRenewal($profile->user);
        $profile->forceFill([
            'status' => ProfileStatus::Suspended,
            'suspended_at' => now(),
            'suspension_reason' => $reason,
            'status_before_suspension' => $profile->status,
        ])->save();
        $profile->user->notifyLater(AccountDecision::suspended($reason, $note));

        return back()->with('status', "The account of {$profile->user->name} is suspended.".($hadMembership ? ' No more payments are taken.' : ''));
    }

    /**
     * Delete an account for good. A running membership ends with it.
     */
    public function destroy(Request $request, Profile $profile): RedirectResponse
    {
        abort_if($this->isTeam($profile), 403);
        [$reason, $note] = $this->reason($request);
        $user = $profile->user;

        $user->delete();
        $user->notifyLater(AccountDecision::removed($reason, $note));

        return back()->with('status', "The account of {$user->name} is removed.");
    }

    /**
     * @return array{string, string|null}
     */
    private function reason(Request $request): array
    {
        $answers = $request->validate([
            'reason' => ['required', Rule::in(array_keys(config('profile.removal_reasons')))],
            'note' => ['nullable', 'string', 'max:500'],
        ], ['reason.required' => 'Choose a reason.']);

        return [config("profile.removal_reasons.{$answers['reason']}"), $answers['note'] ?? null];
    }

    /**
     * Nobody shuts out a colleague here, or themselves.
     */
    private function isTeam(Profile $profile): bool
    {
        return $profile->user->hasAnyRole(['admin', 'super-admin']);
    }
}
