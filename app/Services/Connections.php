<?php

namespace App\Services;

use App\Enums\InterestStatus;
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
        return $this->statuses ??= $this->viewer->findFriendships()
            ->latest('updated_at')->latest('id')
            ->get()
            ->mapWithKeys(function (Friendship $friendship): array {
                $isSender = (int) $friendship->sender_id === $this->viewer->id;

                return [(int) ($isSender ? $friendship->recipient_id : $friendship->sender_id) => match ($friendship->status) {
                    Status::ACCEPTED => InterestStatus::Mutual,
                    Status::DENIED => $isSender ? InterestStatus::NotAccepted : InterestStatus::Declined,
                    Status::BLOCKED => InterestStatus::Blocked,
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
