<?php

namespace App\Services;

use App\Enums\InterestStatus;
use App\Enums\ProfileStatus;
use App\Models\Profile;
use App\Models\User;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Multicaret\Acquaintances\Models\Friendship;
use Multicaret\Acquaintances\Status;

/**
 * Where one member stands with everybody else: interests, blocks and saved members. Reads each of them once.
 */
class Connections
{
    /**
     * @var Collection<int, InterestStatus>|null
     */
    private ?Collection $statuses = null;

    /**
     * @var Collection<int, int>|null
     */
    private ?Collection $favorites = null;

    public function __construct(private User $viewer) {}

    /**
     * User id => status, the latest change first.
     *
     * @return Collection<int, InterestStatus>
     */
    public function statuses(): Collection
    {
        if ($this->statuses !== null) {
            return $this->statuses;
        }

        $friendships = $this->viewer->findFriendships()->latest('updated_at')->latest('id')->get();
        $suspended = Profile::where('status', ProfileStatus::Suspended)
            ->whereIn('user_id', $friendships->flatMap(fn (Friendship $friendship): array => [$friendship->sender_id, $friendship->recipient_id]))
            ->pluck('user_id', 'user_id');

        return $this->statuses = $friendships
            ->mapWithKeys(function (Friendship $friendship) use ($suspended): array {
                $isSender = (int) $friendship->sender_id === $this->viewer->id;
                $otherId = (int) ($isSender ? $friendship->recipient_id : $friendship->sender_id);

                return [$otherId => match (true) {
                    // A suspended member disappears for everybody, also from running conversations.
                    $friendship->status === Status::BLOCKED, $suspended->has($otherId) => InterestStatus::Blocked,
                    $friendship->status === Status::ACCEPTED => InterestStatus::Mutual,
                    $friendship->status === Status::DENIED => $isSender ? InterestStatus::NotAccepted : InterestStatus::Declined,
                    default => $isSender ? InterestStatus::Sent : InterestStatus::Received,
                }];
            });
    }

    /**
     * @return Collection<int, int>
     */
    public function idsWith(InterestStatus ...$statuses): Collection
    {
        return $this->statuses()->filter(fn (InterestStatus $status): bool => in_array($status, $statuses, true))->keys();
    }

    public function statusWith(Profile $member): InterestStatus
    {
        return $this->statuses()->get($member->user_id, InterestStatus::None);
    }

    /**
     * The saved members, the latest first.
     *
     * @return Collection<int, int>
     */
    public function favoriteIds(): Collection
    {
        return $this->favorites ??= $this->viewer->favorites()->orderByPivot('id', 'desc')->pluck('users.id');
    }

    public function hasFavorite(Profile $member): bool
    {
        return $this->favoriteIds()->contains($member->user_id);
    }

    /**
     * Two people may press a button at the same moment. One change for a pair at a time, on fresh data.
     *
     * @template T
     *
     * @param  Closure(self): T  $change
     * @return T
     */
    public function change(Profile $member, Closure $change): mixed
    {
        $pair = collect([$this->viewer->id, $member->user_id])->sort()->implode('-');

        return Cache::lock("connection:{$pair}", 10)->block(5, function () use ($change): mixed {
            $this->statuses = null;

            return $change($this);
        });
    }
}
