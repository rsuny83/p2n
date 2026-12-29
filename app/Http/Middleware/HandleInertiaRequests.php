<?php

namespace App\Http\Middleware;

use App\Enums\InterestStatus;
use App\Enums\ProfileStatus;
use App\Models\Profile;
use App\Models\Report;
use App\Models\User;
use App\Services\Connections;
use App\Services\Conversations;
use App\Settings\BrandSettings;
use App\Settings\MembershipSettings;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Arr;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'brand' => fn (): array => [
                'name' => app(BrandSettings::class)->site_name,
                'tagline' => app(BrandSettings::class)->tagline,
                'logoUrl' => app(BrandSettings::class)->logoUrl(),
            ],
            'membership' => fn (): array => [
                'isOpen' => app(MembershipSettings::class)->is_required,
                'isFull' => (bool) $request->user()?->isFullMember(),
            ],
            'waiting' => fn (): array => $this->countsFor($request->user()),
            'notices' => fn (): array => $this->noticesFor($request->user()),
            'auth' => [
                'user' => ($user = $request->user()) === null ? null : [
                    ...$user->only('id', 'name', 'email', 'email_verified_at'),
                    'role' => $user->roleLabel(),
                ],
                'member' => fn (): ?array => ($profile = $request->user()?->profile) === null ? null : [
                    'gender' => $profile->gender,
                    'isApproved' => $profile->status === ProfileStatus::Approved,
                    'wasApproved' => $profile->wasApproved(),
                    'photoUrl' => $profile->ownPhotoUrl(),
                ],
                'can' => [
                    'reviewProfiles' => (bool) $request->user()?->can('review profiles'),
                    'manageMembers' => (bool) $request->user()?->can('manage members'),
                    'manageReports' => (bool) $request->user()?->can('manage reports'),
                    'suggestMatches' => (bool) $request->user()?->can('suggest matches'),
                    'manageMosques' => (bool) $request->user()?->can('manage mosque partners'),
                    'manageMemberships' => (bool) $request->user()?->can('manage membership plan'),
                    'manageContent' => (bool) $request->user()?->can('manage content'),
                    'manageSettings' => (bool) $request->user()?->can('manage settings'),
                ],
            ],
        ];
    }

    /**
     * The latest news behind the bell.
     *
     * @return array{unread: int, latest: list<array<string, mixed>>}
     */
    private function noticesFor(?User $user): array
    {
        return [
            'unread' => $user?->unreadNotifications()->count() ?? 0,
            'latest' => $user?->notifications()->limit(8)->get()->map(fn (DatabaseNotification $notice): array => [
                'id' => $notice->id,
                ...Arr::only($notice->data, ['icon', 'title', 'url']),
                'isNew' => $notice->read_at === null,
                'when' => $notice->created_at->diffForHumans(),
            ])->all() ?? [],
        ];
    }

    /**
     * What waits for an answer, shown beside the menu.
     *
     * @return array<string, int>
     */
    private function countsFor(?User $user): array
    {
        $counts = [];

        if ($user?->profile?->wasApproved()) {
            $connections = new Connections($user);
            $received = $connections->idsWith(InterestStatus::Received);

            $counts['interests.index'] = $received->isEmpty() ? 0 : Profile::visibleTo($user->profile)->whereIn('user_id', $received)->count();
            $counts['messages.index'] = (new Conversations($user, $connections))->unreadCount();
        }

        if ($user?->can('review profiles')) {
            $counts['admin.reviews.index'] = Profile::waitingForReview()->count();
        }

        if ($user?->can('manage reports')) {
            $counts['admin.reports.index'] = Report::whereNull('handled_at')->count();
        }

        return $counts;
    }
}
