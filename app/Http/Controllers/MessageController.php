<?php

namespace App\Http\Controllers;

use App\Enums\InterestStatus;
use App\Models\Profile;
use App\Notifications\MemberActivity;
use App\Services\Connections;
use App\Services\Conversations;
use App\Services\Matchmaker;
use App\Settings\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    private const int PerPage = 40;

    public function index(Request $request): Response
    {
        $conversations = new Conversations($request->user(), new Connections($request->user()));

        return Inertia::render('Messages/Index', [
            'conversations' => fn () => $conversations->all(),
            'partner' => null,
            'status' => session('status'),
        ]);
    }

    /**
     * One conversation beside the list. The page asks again every few seconds, so new messages appear by themselves.
     */
    public function show(Request $request, int $profile, Matchmaker $matchmaker): Response
    {
        [$conversations, $partner] = $this->open($request, $profile);
        $limit = min(600, max(self::PerPage, $request->integer('limit')));

        $chat = $conversations->with($partner, $limit);
        $conversations->markAsRead($partner);
        $request->user()->unreadNotifications()->where('data->icon', 'message')->where('data->about', $partner->user_id)->update(['read_at' => now()]);

        return Inertia::render('Messages/Index', [
            'partner' => $conversations->partner($partner),
            'chat' => [...$chat, 'nextLimit' => min(600, $limit + self::PerPage), 'mayWrite' => $conversations->mayWriteTo($partner)],
            'conversations' => fn () => $conversations->all(),
            'questionsToAsk' => fn () => $matchmaker->questionsToAsk($request->user()->profile, $partner),
            'reportReasons' => config('profile.report_reasons'),
            'status' => session('status'),
        ]);
    }

    public function store(Request $request, int $profile, SiteSettings $site): RedirectResponse
    {
        $body = $request->validate(['body' => ['required', 'string', 'max:2000']])['body'];
        [$conversations, $partner] = $this->open($request, $profile);
        $user = $request->user();

        $isNews = (new Connections($user))->change($partner, function (Connections $connections) use ($conversations, $partner, $body): bool {
            abort_unless($connections->statusWith($partner) === InterestStatus::Mutual, 404);

            if (! $conversations->mayWriteTo($partner)) {
                throw ValidationException::withMessages(['body' => 'A membership lets you write first. You can always answer when the other person writes to you.']);
            }

            return $conversations->send($partner, $body);
        });

        if ($isNews) {
            $partner->user->notifyLater(MemberActivity::messageReceived($user, $user->profile)->emailOnlyIf($site->email_messages && $partner->email_messages));
        }

        return back();
    }

    /**
     * @return array{Conversations, Profile}
     */
    private function open(Request $request, int $profile): array
    {
        $connections = new Connections($request->user());
        $partner = Profile::with(['user', 'media'])->findOrFail($profile);

        abort_unless($connections->statusWith($partner) === InterestStatus::Mutual, 404);

        return [new Conversations($request->user(), $connections), $partner];
    }
}
