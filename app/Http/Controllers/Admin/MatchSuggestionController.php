<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProfileStatus;
use App\Http\Controllers\Controller;
use App\Models\MatchSuggestion;
use App\Models\Profile;
use App\Notifications\MemberActivity;
use App\Services\Connections;
use App\Services\Matchmaker;
use App\Settings\SiteSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Multicaret\Acquaintances\Models\Friendship;
use Multicaret\Acquaintances\Status;

class MatchSuggestionController extends Controller
{
    private const int ShownMembers = 8;

    private const int ShownMatches = 6;

    public function __construct(private Matchmaker $matchmaker, private SiteSettings $site) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->limit(60, '')->toString();
        $member = $request->integer('member') === 0 ? null : $this->suggestable()->with(['user', 'media'])->find($request->integer('member'));

        return Inertia::render('Admin/Suggestions/Index', [
            'search' => $search,
            'members' => $this->suggestable()->with(['user', 'media'])
                ->when($search !== '', fn (Builder $query): Builder => $query->matchingForTeam($search))
                ->withCount('suggestions')
                // Whoever got the least help comes first.
                ->orderBy('suggestions_count')->oldest('approved_at')->oldest('id')
                ->limit(self::ShownMembers)->get()
                ->map(fn (Profile $profile): array => [...$this->summary($request, $profile), 'suggestions' => $profile->suggestions_count]),
            'member' => $member === null ? null : $this->summary($request, $member),
            'matches' => $member === null ? [] : $this->matchmaker
                ->members($this->matchmaker->rank($member, $this->candidatesFor($member))->take(self::ShownMatches))
                ->map(fn (Profile $match): array => [
                    ...$this->summary($request, $match),
                    'score' => $match->getAttribute('match_score'),
                    'reasons' => $this->matchmaker->reasons($member, $match),
                ]),
            'recent' => $this->recent(),
            'status' => session('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $answers = $request->validate([
            'member' => ['required', 'integer'],
            'match' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        $member = $this->suggestable()->with('user')->findOrFail($answers['member']);
        $match = $this->candidatesFor($member)->with('user')->find($answers['match']);

        if ($match === null) {
            throw ValidationException::withMessages(['match' => 'These two can no longer be suggested. They may already be in contact.']);
        }

        MatchSuggestion::introduce($member, $match, $request->user(), $answers['note'] ?? null);

        foreach ([[$member, $match], [$match, $member]] as [$receiver, $suggested]) {
            if ($this->site->email_interests && $receiver->email_interests) {
                $receiver->user->notifyLater(MemberActivity::matchSuggested($suggested->user, $suggested));
            }
        }

        return to_route('admin.suggestions.index', ['member' => $member->id])
            ->with('status', "{$member->user->firstName()} and {$match->user->firstName()} now see each other first on their dashboards.");
    }

    /**
     * @return Builder<Profile>
     */
    private function suggestable(): Builder
    {
        return Profile::where('status', ProfileStatus::Approved)->where('is_visible', true);
    }

    /**
     * People this member can meet, has no contact with and was not told about yet.
     *
     * @return Builder<Profile>
     */
    private function candidatesFor(Profile $member): Builder
    {
        return Profile::visibleTo($member)
            ->whereNotIn('user_id', (new Connections($member->user))->statuses()->keys())
            ->whereNotIn('id', $member->suggestions()->select('suggested_profile_id'));
    }

    /**
     * The latest pairs and what became of them.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function recent(): Collection
    {
        // Each pair has two rows. The one with the lower profile id stands for both.
        $pairs = MatchSuggestion::with(['profile.user', 'suggestedProfile.user'])
            ->whereColumn('profile_id', '<', 'suggested_profile_id')
            ->latest('id')->limit(10)->get();

        $userIds = $pairs->flatMap(fn (MatchSuggestion $pair): array => [$pair->profile->user_id, $pair->suggestedProfile->user_id]);
        $contacts = Friendship::whereIn('sender_id', $userIds)->whereIn('recipient_id', $userIds)->get()
            ->keyBy(fn (Friendship $contact): string => $this->pairKey($contact->sender_id, $contact->recipient_id));
        $dismissals = MatchSuggestion::whereNotNull('dismissed_at')
            ->whereIn('profile_id', $pairs->flatMap(fn (MatchSuggestion $pair): array => [$pair->profile_id, $pair->suggested_profile_id]))
            ->get()->keyBy(fn (MatchSuggestion $row): string => $this->pairKey($row->profile_id, $row->suggested_profile_id));

        return $pairs->map(fn (MatchSuggestion $pair): array => [
            'id' => $pair->id,
            'names' => [$pair->profile->user->name, $pair->suggestedProfile->user->name],
            'sentAt' => $pair->created_at->diffForHumans(),
            'outcome' => match ($contacts->get($this->pairKey($pair->profile->user_id, $pair->suggestedProfile->user_id))?->status) {
                Status::ACCEPTED => 'mutual',
                Status::PENDING => 'interest',
                Status::DENIED, Status::BLOCKED => 'declined',
                default => $dismissals->has($this->pairKey($pair->profile_id, $pair->suggested_profile_id)) ? 'declined' : 'waiting',
            },
        ]);
    }

    private function pairKey(int|string $one, int|string $two): string
    {
        return min((int) $one, (int) $two).'-'.max((int) $one, (int) $two);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Request $request, Profile $profile): array
    {
        return [
            'id' => $profile->id,
            'name' => $profile->user->name,
            'gender' => $profile->gender,
            'age' => $profile->date_of_birth->age,
            'city' => $profile->city,
            'occupation' => $profile->occupation,
            'photoUrl' => $request->user()->can('moderate photos') ? $profile->ownPhotoUrl() : null,
        ];
    }
}
