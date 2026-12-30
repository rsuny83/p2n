<?php

namespace App\Http\Controllers;

use App\Enums\IdentityStatus;
use App\Enums\InterestStatus;
use App\Enums\ProfileStatus;
use App\Http\Requests\MatchFiltersRequest;
use App\Models\Profile;
use App\Services\Connections;
use App\Services\Matchmaker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    private const int PerPage = 18;

    public function __construct(private Matchmaker $matchmaker) {}

    /**
     * Search the approved members. Only people who are approved themselves can look.
     */
    public function index(MatchFiltersRequest $request): Response|RedirectResponse
    {
        $viewer = $request->user()->profile;

        if ($viewer->status !== ProfileStatus::Approved) {
            return to_route('dashboard')->with('status', 'Search opens as soon as our team has approved your profile.');
        }

        $isFullMember = $request->user()->isFullMember();
        // Without a membership the search has age, town and words, newest members first.
        $filters = $isFullMember ? $request->filters() : Arr::except($request->filters(), MatchFiltersRequest::Choices);
        $sort = $isFullMember ? $request->validated('sort') ?? 'match' : 'newest';
        $scores = $this->matchmaker->rank($viewer, Profile::visibleTo($viewer)->fitting($filters));

        if ($sort === 'newest') {
            $scores = $scores->sortKeysDesc();
        }

        return Inertia::render('Members/Index', [
            'members' => $this->paginate($request, $scores),
            'status' => session('status'),
            'filters' => (object) $filters,
            'sort' => $sort,
            'isLimited' => ! $isFullMember,
            'preferences' => $viewer->preferences ? (object) $viewer->preferences : null,
            'ages' => [config('profile.minimum_age'), config('profile.maximum_age')],
            'cities' => config('profile.cities'),
            'choices' => collect(MatchFiltersRequest::Choices)->mapWithKeys(fn (string $question): array => [$question => [
                'label' => config("profile.questions.{$question}"),
                'options' => config("profile.options.{$question}"),
            ]]),
        ]);
    }

    public function show(Request $request, int $profile): Response
    {
        $connections = new Connections($request->user());
        $viewer = $request->user()->profile;
        abort_unless($viewer?->status === ProfileStatus::Approved, 404);

        // Mutual interest keeps a profile open while it is hidden from the search.
        $member = Profile::with(['user', 'media'])
            ->where(fn (Builder $query): Builder => $query->visibleTo($viewer)->orWhere(fn (Builder $query): Builder => $query
                ->where('status', ProfileStatus::Approved)
                ->whereIn('user_id', $connections->idsWith(InterestStatus::Mutual))))
            ->findOrFail($profile);
        $member->setAttribute('match_score', $this->matchmaker->score($viewer, $member));

        return Inertia::render('Members/Show', [
            'member' => [
                ...$member->summaryFor($request->user(), $connections),
                'photos' => $member->photosFor($request->user(), $connections),
                'photoPrivacy' => $member->photo_privacy,
                'isIdentityChecked' => $member->identityCheck?->status === IdentityStatus::Accepted,
                'aboutMe' => $member->about_me,
                'lookingFor' => $member->looking_for,
            ],
            'answers' => $member->answersForMembers(),
            'reasons' => $this->matchmaker->reasons($viewer, $member),
            'marriageAnswers' => $this->matchmaker->marriageAnswers($viewer, $member),
            'reportReasons' => config('profile.report_reasons'),
            'status' => session('status'),
            'theirFit' => (int) round(($this->matchmaker->fit($member, $viewer) ?? 0) * 100),
        ]);
    }

    /**
     * Load names and photos for one page only.
     *
     * @param  Collection<int, int>  $scores
     */
    private function paginate(Request $request, Collection $scores): LengthAwarePaginator
    {
        $connections = new Connections($request->user());
        $page = LengthAwarePaginator::resolveCurrentPage();
        $visible = $this->matchmaker->members($scores->forPage($page, self::PerPage));

        return (new LengthAwarePaginator(
            $visible->map(fn (Profile $member): array => $member->summaryFor($request->user(), $connections)),
            $scores->count(),
            self::PerPage,
            $page,
            ['path' => route('members.index')],
        ))->withQueryString();
    }
}
