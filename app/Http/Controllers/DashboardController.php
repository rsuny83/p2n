<?php

namespace App\Http\Controllers;

use App\Enums\IdentityStatus;
use App\Enums\InterestStatus;
use App\Enums\PhotoStatus;
use App\Enums\ProfileStatus;
use App\Models\MosquePartner;
use App\Models\Profile;
use App\Models\Report;
use App\Models\User;
use App\Services\Connections;
use App\Services\Conversations;
use App\Services\Matchmaker;
use App\Settings\MembershipSettings;
use App\Settings\SiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class DashboardController extends Controller
{
    private const int ShownMatches = 6;

    private const int ShownContacts = 3;

    private const int ShownReviews = 6;

    private const int ChartDays = 14;

    public function __construct(private Matchmaker $matchmaker, private SiteSettings $settings, private MembershipSettings $membership) {}

    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return $user->profile === null && $user->can('review profiles')
            ? $this->forStaff($user)
            : $this->forMember($user, $user->profile);
    }

    private function forMember(User $user, ?Profile $profile): Response
    {
        $isApproved = $profile?->status === ProfileStatus::Approved;
        $connections = new Connections($user);
        $suggestions = $isApproved ? $profile->suggestions()->get()->keyBy('suggested_profile_id') : collect();
        $dismissed = $suggestions->whereNotNull('dismissed_at')->keys();
        // Suggest new people only, not those with whom something is already going on.
        $scores = $isApproved
            ? $this->matchmaker->rank($profile, Profile::visibleTo($profile)->whereNotIn('user_id', $connections->statuses()->keys())->whereNotIn('id', $dismissed))
                ->filter(fn (int $score, int $id): bool => $score >= $this->settings->minimum_match_score || $suggestions->has($id))
                // People chosen by the team come first. The order by score stays as it is.
                ->partition(fn (int $score, int $id): bool => $suggestions->has($id))
                ->pipe(fn (Collection $parts): Collection => $parts[0]->union($parts[1]))
            : collect();

        // What the team suggests is always free to see.
        $openScores = $user->isFullMember() ? $scores : $scores->filter(fn (int $score, int $id): bool => $suggestions->has($id))
            ->union($scores->reject(fn (int $score, int $id): bool => $suggestions->has($id))->take($this->membership->free_matches));

        return Inertia::render('Dashboard', [
            'status' => session('status'),
            'firstName' => $user->firstName(),
            'emailVerified' => $user->hasVerifiedEmail(),
            'profile' => $profile === null ? null : [
                'status' => $profile->status,
                'gender' => $profile->gender,
                'isVisible' => $profile->is_visible,
                'rejectionReason' => $profile->rejection_reason,
                'nextStep' => $profile->nextStep(),
                'identity' => $profile->needsIdentityCheck() ? $profile->identityCheck?->status ?? 'missing' : null,
                'strength' => $profile->strength(),
            ],
            'matchCount' => $scores->count(),
            'lockedMatches' => $scores->count() - $openScores->count(),
            'matches' => $this->matchmaker->members($openScores->take(self::ShownMatches))
                ->map(fn (Profile $match): array => [
                    ...$match->summaryFor($user, $connections),
                    'reasons' => $this->matchmaker->reasons($profile, $match),
                    'suggestion' => ($suggestion = $suggestions->get($match->id)) === null ? null : ['note' => $suggestion->note],
                ])->values(),
            'admirers' => fn (): Collection => $isApproved ? $this->admirers($user, $profile, $connections) : collect(),
            'conversations' => fn (): Collection => $isApproved ? (new Conversations($user, $connections))->all()->take(self::ShownContacts) : collect(),
            'wishes' => $profile?->preferenceLabels() ?? [],
            'photos' => $profile === null ? null : [
                'approved' => $profile->getMedia(Profile::Photos, ['status' => PhotoStatus::Approved->value])->count(),
                'pending' => $profile->getMedia(Profile::Photos, ['status' => PhotoStatus::Pending->value])->count(),
                'privacy' => config("profile.options.photo_privacy.{$profile->photo_privacy}"),
            ],
        ]);
    }

    /**
     * The latest people who wait for an answer to their interest.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function admirers(User $user, Profile $profile, Connections $connections): Collection
    {
        $waiting = $connections->idsWith(InterestStatus::Received);

        return Profile::visibleTo($profile)->with(['user', 'media'])->whereIn('user_id', $waiting)->get()
            ->sortBy(fn (Profile $member): int => $waiting->search($member->user_id))
            ->take(self::ShownContacts)
            ->map(fn (Profile $member): array => $member->summaryFor($user, $connections))
            ->values();
    }

    private function forStaff(User $user): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'status' => session('status'),
            'firstName' => $user->firstName(),
            'counts' => fn (): array => [
                'waiting' => Profile::waitingForReview()->count(),
                'approved' => Profile::where('status', ProfileStatus::Approved)->count(),
                'unfinished' => Profile::where('status', ProfileStatus::Draft)->count(),
                'newPhotos' => Media::where('collection_name', Profile::Photos)
                    ->where('custom_properties->status', PhotoStatus::Pending->value)->count(),
            ],
            'queue' => fn (): Collection => $this->queue($user),
            'reports' => fn (): Collection => $user->can('manage reports') ? $this->openReports() : collect(),
            'newest' => fn (): Collection => $user->can('manage members')
                ? Profile::with(['user', 'media'])->latest('id')->limit(4)->get()->map(fn (Profile $profile): array => [
                    ...$this->person($user, $profile),
                    'email' => $profile->user->email,
                    'status' => $profile->status,
                    'joinedAt' => $profile->created_at->diffForHumans(),
                ])
                : collect(),
            'mosques' => $user->can('manage mosque partners')
                ? MosquePartner::has('members')->withCount('members')->orderByDesc('members_count')->orderBy('name')->limit(5)->get()
                    ->map(fn (MosquePartner $mosque): array => ['id' => $mosque->id, 'name' => $mosque->name, 'city' => $mosque->city, 'joined' => $mosque->members_count])
                : [],
            'signUps' => $this->signUpsPerDay(),
        ]);
    }

    /**
     * The profiles that wait longest, with what the team has to look at.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function queue(User $user): Collection
    {
        return Profile::waitingForReview()->with(['user.mosquePartner', 'media', 'identityCheck'])->oldest('submitted_at')->oldest('id')->limit(self::ShownReviews)->get()
            ->map(function (Profile $profile) use ($user): array {
                $newPhotos = $profile->getMedia(Profile::Photos, ['status' => PhotoStatus::Pending->value]);
                $mayModeratePhotos = $user->can('moderate photos');
                $identity = $profile->identityCheck?->status;

                return [
                    ...$this->person($user, $profile),
                    'version' => $profile->updated_at->getTimestamp(),
                    'occupation' => $profile->occupation,
                    'submittedAt' => $profile->submitted_at?->diffForHumans(),
                    'aboutMe' => $profile->about_me,
                    'lookingFor' => $profile->looking_for,
                    'tasks' => array_values(array_filter([
                        $newPhotos->isEmpty() ? null : $newPhotos->count().' new '.Str::plural('photo', $newPhotos->count()),
                        match (true) {
                            $identity === IdentityStatus::Waiting => 'Identity check to look at',
                            $profile->needsIdentityCheck() => 'No identity check yet',
                            default => null,
                        },
                        $profile->user->mosquePartner === null ? null : "Through {$profile->user->mosquePartner->name}",
                    ])),
                    'isNew' => $profile->status === ProfileStatus::Pending,
                    'newPhotos' => $mayModeratePhotos ? $newPhotos->map(fn (Media $photo): array => [
                        'id' => $photo->uuid,
                        'url' => route('photos.show', [$photo->uuid, 'card']),
                        'largeUrl' => route('photos.show', [$photo->uuid, 'large']),
                    ])->values() : [],
                    // The identity picture needs a closer look on the review page.
                    'mayApprove' => ($newPhotos->isEmpty() || $mayModeratePhotos) && $identity !== IdentityStatus::Waiting && ! $profile->needsIdentityCheck(),
                ];
            });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function openReports(): Collection
    {
        return Report::whereNull('handled_at')->with('reported')->oldest('id')->limit(self::ShownContacts)->get()->map(fn (Report $report): array => [
            'id' => $report->id,
            'reason' => config("profile.report_reasons.{$report->reason}", $report->reason),
            'member' => $report->reported->name,
            'sentAt' => $report->created_at->diffForHumans(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function person(User $viewer, Profile $profile): array
    {
        return [
            'id' => $profile->id,
            'name' => $profile->user->name,
            'gender' => $profile->gender,
            'age' => $profile->date_of_birth->age,
            'city' => $profile->city,
            'photoUrl' => $viewer->can('moderate photos') ? $profile->ownPhotoUrl() : null,
        ];
    }

    /**
     * @return list<array{date: string, count: int}>
     */
    private function signUpsPerDay(): array
    {
        $firstDay = today()->subDays(self::ChartDays - 1);
        $counts = Profile::where('created_at', '>=', $firstDay)
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->groupBy('day')
            ->toBase()->pluck('total', 'day');

        return collect(range(0, self::ChartDays - 1))
            ->map(fn (int $offset): string => $firstDay->copy()->addDays($offset)->toDateString())
            ->map(fn (string $day): array => ['date' => $day, 'count' => (int) ($counts[$day] ?? 0)])
            ->all();
    }
}
