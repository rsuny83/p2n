<?php

namespace App\Services;

use App\Enums\InterestStatus;
use App\Models\Profile;
use App\Models\User;
use Cmgmyr\Messenger\Models\Message;
use Cmgmyr\Messenger\Models\Participant;
use Cmgmyr\Messenger\Models\Thread;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The private conversations of one member, on top of cmgmyr/messenger. Only mutual interest opens one.
 */
class Conversations
{
    public function __construct(private User $viewer, private Connections $connections) {}

    /**
     * Everybody the member may write to, the latest message first.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function all(): Collection
    {
        $partnerIds = $this->connections->idsWith(InterestStatus::Mutual);
        $threads = Participant::whereIn('thread_id', Participant::where('user_id', $this->viewer->id)->select('thread_id'))
            ->whereIn('user_id', $partnerIds)
            ->pluck('thread_id', 'user_id');
        $latest = Message::whereIn('id', Message::whereIn('thread_id', $threads)->groupBy('thread_id')->selectRaw('max(id)'))->get()->keyBy('thread_id');
        $unread = $this->unread()->groupBy('thread_id')->selectRaw('thread_id, count(*) as total')->toBase()->pluck('total', 'thread_id');

        return Profile::with(['user', 'media'])->whereIn('user_id', $partnerIds)->get()
            ->map(function (Profile $partner) use ($threads, $latest, $unread, $partnerIds): array {
                $threadId = $threads->get($partner->user_id);
                $message = $latest->get($threadId);

                return [
                    ...$this->partner($partner),
                    'preview' => $message === null ? null : Str::limit($message->body, 60),
                    'isOwn' => $message?->user_id === $this->viewer->id,
                    'sentAt' => $message?->created_at,
                    'unread' => (int) $unread->get($threadId, 0),
                    'order' => [-($message?->id ?? 0), $partnerIds->search($partner->user_id)],
                ];
            })
            ->sortBy('order')
            ->map(fn (array $conversation): array => collect($conversation)->except('order')->all())
            ->values();
    }

    /**
     * The person on the other side, as far as the chat shows them.
     *
     * @return array<string, mixed>
     */
    public function partner(Profile $partner): array
    {
        return [
            'id' => $partner->id,
            'firstName' => $partner->user->firstName(),
            'gender' => $partner->gender,
            'photo' => $partner->photosFor($this->viewer, $this->connections)[0] ?? null,
        ];
    }

    /**
     * The newest messages, oldest first.
     *
     * @return array{messages: list<array{id: int, body: string, isOwn: bool, sentAt: mixed}>, hasMore: bool, seenUntil: int}
     */
    public function with(Profile $partner, int $limit): array
    {
        $thread = $this->thread($partner);

        if ($thread === null) {
            return ['messages' => [], 'hasMore' => false, 'seenUntil' => 0];
        }

        $messages = $thread->messages()->latest('id')->limit($limit + 1)->get();
        $readAt = $thread->participants()->where('user_id', $partner->user_id)->value('last_read');

        return [
            'messages' => $messages->take($limit)->reverse()->values()->map(fn (Message $message): array => [
                'id' => $message->id,
                'body' => $message->body,
                'isOwn' => $message->user_id === $this->viewer->id,
                'sentAt' => $message->created_at,
            ])->all(),
            'hasMore' => $messages->count() > $limit,
            'seenUntil' => $readAt === null ? 0 : (int) $messages->where('user_id', $this->viewer->id)->where('created_at', '<=', $readAt)->max('id'),
        ];
    }

    public function markAsRead(Profile $partner): void
    {
        $this->thread($partner)?->markAsRead($this->viewer->id);
    }

    /**
     * Full members start conversations. Everybody may answer somebody who wrote first.
     */
    public function mayWriteTo(Profile $partner): bool
    {
        return $this->viewer->isFullMember()
            || (int) $this->thread($partner)?->messages()->oldest('id')->value('user_id') === $partner->user_id;
    }

    /**
     * Send a message. Returns whether the other person should hear of it: not while they have the chat open, and once for a row of messages.
     */
    public function send(Profile $partner, string $body): bool
    {
        $thread = $this->thread($partner) ?? tap(Thread::create(['subject' => 'Private conversation']))
            ->addParticipant([$this->viewer->id, $partner->user_id]);

        $hadReadAll = Message::unreadForUser($partner->user_id)->where('thread_id', $thread->id)->doesntExist();
        // An open chat asks for news every five seconds, and marks what is there as read.
        $hasChatOpen = $thread->participants()->where('user_id', $partner->user_id)->where('last_read', '>', now()->subSeconds(15))->exists();

        $thread->messages()->create(['user_id' => $this->viewer->id, 'body' => $body]);
        $thread->markAsRead($this->viewer->id);

        return $hadReadAll && ! $hasChatOpen;
    }

    public function unreadCount(): int
    {
        return $this->unread()->count();
    }

    private function unread(): mixed
    {
        return Message::unreadForUser($this->viewer->id)->whereIn('user_id', $this->connections->idsWith(InterestStatus::Mutual));
    }

    private function thread(Profile $partner): ?Thread
    {
        return Thread::between([$this->viewer->id, $partner->user_id])->first();
    }
}
