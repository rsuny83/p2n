<?php

namespace App\Http\Controllers;

use App\Enums\InterestStatus;
use App\Http\Controllers\Concerns\FindsMembers;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\MemberActivity;
use App\Services\Connections;
use App\Settings\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InterestController extends Controller
{
    use FindsMembers;

    private const int PerPage = 12;

    public function __construct(private SiteSettings $site) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $connections = new Connections($user);
        $lists = [
            'received' => $connections->idsWith(InterestStatus::Received),
            'sent' => $connections->idsWith(InterestStatus::Sent, InterestStatus::NotAccepted),
            'mutual' => $connections->idsWith(InterestStatus::Mutual),
            'saved' => $connections->favoriteIds(),
            'declined' => $connections->idsWith(InterestStatus::Declined),
        ];
        $visible = Profile::visibleTo($user->profile)->whereIn('user_id', collect($lists)->flatten()->unique())->pluck('user_id');
        $lists = array_map(fn ($ids) => $ids->intersect($visible)->values(), $lists);
        $tab = array_key_exists($this->text($request, 'show'), $lists) ? $request->query('show') : 'received';

        $members = Profile::with(['user', 'media'])
            ->whereIn('user_id', $lists[$tab]->forPage($request->integer('page', 1), self::PerPage))
            ->get()
            ->sortBy(fn (Profile $member): int => $lists[$tab]->search($member->user_id));

        return Inertia::render('Interests/Index', [
            'tab' => $tab,
            'totals' => array_map(fn ($ids): int => $ids->count(), $lists),
            'members' => $members->map(fn (Profile $member): array => $member->summaryFor($user, $connections))->values(),
            'pages' => max(1, (int) ceil($lists[$tab]->count() / self::PerPage)),
            'page' => $request->integer('page', 1),
            'status' => session('status'),
        ]);
    }

    /**
     * Show interest. When the other person was first, this is a yes to them.
     */
    public function store(Request $request, int $profile): RedirectResponse
    {
        $user = $request->user();
        $member = $this->visibleMember($request, $profile);
        $name = $member->user->firstName();

        $message = (new Connections($user))->change($member, function (Connections $connections) use ($user, $member, $name): string {
            switch ($connections->statusWith($member)) {
                case InterestStatus::Received:
                case InterestStatus::Declined:
                    return $this->accept($user, $member);
                case InterestStatus::None:
                    $today = "interests:{$user->id}:".today()->toDateString();

                    if (RateLimiter::tooManyAttempts($today, $this->site->interests_per_day)) {
                        return 'You can show interest in '.trans_choice('{1} one person|[2,*] :count people', $this->site->interests_per_day).' a day. Please come back tomorrow, insha’Allah.';
                    }

                    RateLimiter::hit($today, 86400);
                    $user->befriend($member->user);

                    $member->user->notifyLater(MemberActivity::interestReceived($user)->emailOnlyIf($this->site->email_interests && $member->email_interests));

                    return "{$name} can now see your interest.";
                default:
                    return 'Nothing has changed.';
            }
        });

        return back()->with('status', $message);
    }

    /**
     * Answer an interest.
     */
    public function update(Request $request, int $profile): RedirectResponse
    {
        $answer = $request->validate(['answer' => ['required', Rule::in(['accept', 'decline'])]])['answer'];
        $user = $request->user();
        $member = $this->visibleMember($request, $profile);

        $message = (new Connections($user))->change($member, fn (Connections $connections): string => match (true) {
            $answer === 'accept' && in_array($connections->statusWith($member), [InterestStatus::Received, InterestStatus::Declined], true) => $this->accept($user, $member),
            $answer === 'decline' && $connections->statusWith($member) === InterestStatus::Received => $this->decline($user, $member),
            default => 'Nothing has changed.',
        });

        return back()->with('status', $message);
    }

    /**
     * Take back an interest, or end the contact after a mutual one.
     */
    public function destroy(Request $request, int $profile): RedirectResponse
    {
        $user = $request->user();
        $member = Profile::with('user')->findOrFail($profile);

        $hasEnded = false;

        $message = (new Connections($user))->change($member, function (Connections $connections) use ($user, $member, &$hasEnded): string {
            $status = $connections->statusWith($member);
            $hasEnded = $status === InterestStatus::Mutual;

            if ($status !== InterestStatus::Sent && $status !== InterestStatus::Mutual) {
                return 'Nothing has changed.';
            }

            $user->unfriend($member->user);
            $user->forgetNoticesAbout($member->user);
            $member->user->forgetNoticesAbout($user);

            return $status === InterestStatus::Sent
                ? 'Your interest is taken back.'
                : "The contact with {$member->user->firstName()} has ended. You can no longer write to each other.";
        });

        // The conversation is closed now, so there may be no page to go back to.
        return ($hasEnded ? to_route('interests.index') : back())->with('status', $message);
    }

    private function accept(User $user, Profile $member): string
    {
        $user->acceptFriendRequest($member->user);

        $member->user->notifyLater(MemberActivity::interestAccepted($user, $user->profile)->emailOnlyIf($this->site->email_interests && $member->email_interests));

        return "Your interest is mutual, alhamdulillah. You and {$member->user->firstName()} can now write to each other.";
    }

    private function decline(User $user, Profile $member): string
    {
        $user->denyFriendRequest($member->user);

        return "You declined. {$member->user->firstName()} gets no email about it.";
    }
}
