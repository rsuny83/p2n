<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PhotoStatus;
use App\Enums\ProfileStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewProfileRequest;
use App\Models\Profile;
use App\Notifications\ProfileReviewed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ProfileReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->limit(60, '')->toString();
        $lists = [
            'waiting' => Profile::waitingForReview(),
            'approved' => Profile::where('status', ProfileStatus::Approved),
            'rejected' => Profile::where('status', ProfileStatus::Rejected),
        ];

        if ($search !== '') {
            $lists = array_map(fn (Builder $list): Builder => $list->matchingForTeam($search), $lists);
        }

        $counts = array_map(fn (Builder $list): int => $list->count(), $lists);

        // A search opens on the first list that has somebody in it.
        $filter = array_key_exists($request->string('show')->toString(), $lists)
            ? $request->query('show')
            : ($search === '' ? 'waiting' : array_key_first(array_filter($counts)) ?? 'waiting');

        return Inertia::render('Admin/Reviews/Index', [
            'filter' => $filter,
            'search' => $search ?: null,
            'counts' => $counts,
            'profiles' => $lists[$filter]->with(['user', 'media'])
                ->orderBy('submitted_at', $filter === 'waiting' ? 'asc' : 'desc')
                ->paginate(20)->withQueryString()
                ->through(fn (Profile $profile): array => [
                    ...$this->summary($profile),
                    'photoUrl' => $this->photoUrl($request, $profile->getMedia(Profile::Photos)->first()),
                    'newPhotos' => $profile->getMedia(Profile::Photos, ['status' => PhotoStatus::Pending->value])->count(),
                ]),
            'status' => session('status'),
        ]);
    }

    public function show(Request $request, Profile $profile): Response
    {
        abort_if($profile->status === ProfileStatus::Draft, 404);

        return Inertia::render('Admin/Reviews/Show', [
            'profile' => [
                ...$this->summary($profile),
                'version' => $profile->updated_at->getTimestamp(),
                'emailVerified' => $profile->user->hasVerifiedEmail(),
                'joinedOnPaper' => $profile->user->registered_by !== null,
                'joinedThrough' => $profile->user->mosquePartner?->name,
                'rejectionReason' => $profile->rejection_reason,
                'aboutMe' => $profile->about_me,
                'lookingFor' => $profile->looking_for,
            ],
            'answers' => $profile->answers(),
            'photos' => $request->user()->can('moderate photos')
                ? $profile->photos()->orderBy('order_column')->get()->map(fn (Media $photo): array => [
                    'id' => $photo->uuid,
                    'url' => $this->photoUrl($request, $photo),
                    'largeUrl' => route('photos.show', [$photo->uuid, 'large']),
                    'status' => $photo->getCustomProperty('status'),
                ])
                : [],
        ]);
    }

    public function update(ReviewProfileRequest $request, Profile $profile): RedirectResponse
    {
        $decision = $request->enum('decision', ProfileStatus::class);
        $photoDecisions = $request->validated('photos', []);
        $isNewDecision = $decision !== null && $decision !== $profile->status;

        DB::transaction(function () use ($request, $profile, $decision, $photoDecisions): void {
            foreach ($profile->photos()->whereIn('uuid', array_keys($photoDecisions))->get() as $photo) {
                $photo->setCustomProperty('status', $photoDecisions[$photo->uuid])->save();
            }

            $profile->forceFill([
                'status' => $decision ?? $profile->status,
                'rejection_reason' => $decision === ProfileStatus::Rejected ? $request->validated('reason') : null,
                'approved_at' => match ($decision) {
                    ProfileStatus::Approved => $profile->approved_at ?? now(),
                    ProfileStatus::Rejected => null,
                    default => $profile->approved_at,
                },
                'reviewed_at' => now(),
                'reviewed_by' => $request->user()->id,
            ])->save();
        });

        $rejectedPhotos = count(array_keys($photoDecisions, PhotoStatus::Rejected->value, true));
        $message = "Review of {$profile->user->name} saved.";

        if ($isNewDecision || $rejectedPhotos > 0) {
            try {
                $profile->user->notify(new ProfileReviewed($isNewDecision ? $decision : null, $rejectedPhotos, $request->validated('reason')));
            } catch (TransportExceptionInterface $exception) {
                report($exception);
                $message .= ' The email to the member could not be sent. Check the email settings.';
            }
        }

        return to_route('admin.reviews.index')->with('status', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Profile $profile): array
    {
        return [
            'id' => $profile->id,
            'name' => $profile->user->name,
            'gender' => $profile->gender,
            'age' => $profile->date_of_birth->age,
            'city' => $profile->city,
            'status' => $profile->status,
            'submittedAt' => $profile->submitted_at?->diffForHumans(),
        ];
    }

    private function photoUrl(Request $request, ?Media $photo): ?string
    {
        return $photo !== null && $request->user()->can('moderate photos') ? route('photos.show', [$photo->uuid, 'card']) : null;
    }
}
