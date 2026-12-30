<?php

namespace App\Models;

use App\Enums\IdentityStatus;
use App\Enums\InterestStatus;
use App\Enums\PhotoStatus;
use App\Enums\ProfileStatus;
use App\Notifications\TeamAlert;
use App\Services\Connections;
use App\Settings\SiteSettings;
use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Multicaret\Acquaintances\Models\Friendship;
use Multicaret\Acquaintances\Status;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable([
    'gender', 'date_of_birth', 'city',
    'marital_status', 'children', 'ethnicity', 'height_cm', 'education', 'occupation', 'residency',
    'religious_practice', 'prayer', 'maslak', 'hijab_or_beard', 'smoking', 'relocate',
    'marriage_timing', 'future_home', 'future_children', 'schooling', 'work_and_home', 'money', 'faith_at_home', 'family_role',
    'photo_privacy', 'about_me', 'looking_for', 'preferences',
])]
class Profile extends Model implements HasMedia
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory, InteractsWithMedia;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_visible' => true, 'email_interests' => true, 'email_messages' => true];

    /**
     * The media collection with the member's photos.
     */
    public const string Photos = 'photos';

    /**
     * The steps after registration, with the answers each one must have. The marriage questions may be skipped.
     *
     * @var array<string, list<string>>
     */
    public const array Steps = [
        'background' => ['marital_status', 'children', 'ethnicity', 'height_cm', 'education', 'occupation'],
        'faith' => ['religious_practice', 'prayer', 'hijab_or_beard', 'smoking', 'relocate'],
        'plans' => [],
        'photos' => ['photo_privacy'],
        'words' => ['about_me', 'looking_for'],
    ];

    protected static function booted(): void
    {
        // The check was about this date of birth. Through the model, so that the picture goes too.
        static::updated(fn (Profile $profile) => $profile->wasChanged('date_of_birth') ? $profile->identityCheck()->first()?->delete() : null);
        static::deleting(fn (Profile $profile) => $profile->identityCheck()->first()?->delete());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProfileStatus::class,
            'date_of_birth' => 'date',
            'height_cm' => 'integer',
            'preferences' => 'array',
            'is_visible' => 'boolean',
            'email_interests' => 'boolean',
            'email_messages' => 'boolean',
            'approved_at' => 'datetime',
            'consented_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasOne<IdentityCheck, $this>
     */
    public function identityCheck(): HasOne
    {
        return $this->hasOne(IdentityCheck::class);
    }

    /**
     * Members who were approved before keep their place without one.
     */
    public function needsIdentityCheck(): bool
    {
        return $this->approved_at === null
            && app(SiteSettings::class)->require_identity_check
            && $this->identityCheck?->status !== IdentityStatus::Accepted;
    }

    /**
     * Written on paper in the selfie, so that nobody can send a picture they found.
     */
    public function identityCode(): string
    {
        return str_pad((string) (hexdec(substr(hash_hmac('sha256', "identity-{$this->id}", config('app.key')), 0, 6)) % 10000), 4, '0', STR_PAD_LEFT);
    }

    /**
     * People the team recommended to this member.
     *
     * @return HasMany<MatchSuggestion, $this>
     */
    public function suggestions(): HasMany
    {
        return $this->hasMany(MatchSuggestion::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::Photos)->useDisk('photos');
    }

    /**
     * Sizes are made during the upload, without queues or image tools, so they work on shared hosting.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('large')->fit(Fit::Max, 1200, 1500)->format('jpg')->nonOptimized()->nonQueued();
        $this->addMediaConversion('card')->fit(Fit::Crop, 600, 780)->format('jpg')->nonOptimized()->nonQueued();
        $this->addMediaConversion('blurred')->fit(Fit::Crop, 60, 78)->blur(30)->format('jpg')->nonOptimized()->nonQueued();
    }

    /**
     * @return MorphMany<Media, $this>
     */
    public function photos(): MorphMany
    {
        return $this->media()->where('collection_name', self::Photos);
    }

    /**
     * Approved now, or approved before and only waiting for a second look at a change.
     */
    public function wasApproved(): bool
    {
        return $this->status === ProfileStatus::Approved
            || ($this->status === ProfileStatus::Pending && $this->approved_at !== null);
    }

    /**
     * Whether this person may open this photo in this size. Everyone else gets the blurred one.
     */
    public function showsPhotoTo(User $viewer, Media $photo, string $size, ?Connections $connections = null): bool
    {
        if ($viewer->id === $this->user_id || $viewer->can('moderate photos')) {
            return true;
        }

        if ($photo->getCustomProperty('status') !== PhotoStatus::Approved->value || ! $this->wasApproved() || ! $viewer->profile?->wasApproved()) {
            return false;
        }

        $status = ($connections ?? new Connections($viewer))->statusWith($this);

        // A hidden profile, or one in review, stays open only to people with mutual interest.
        if ($status === InterestStatus::Blocked || ($status !== InterestStatus::Mutual && (! $this->is_visible || $this->status !== ProfileStatus::Approved))) {
            return false;
        }

        return match (true) {
            $size === 'blurred', $this->photo_privacy === 'members' => true,
            $this->photo_privacy === 'accepted' => $status === InterestStatus::Mutual,
            default => false,
        };
    }

    /**
     * The approved photos this person gets to see, blurred where the member chose so.
     *
     * @return list<array{url: string, largeUrl: string|null}>
     */
    public function photosFor(User $viewer, ?Connections $connections = null): array
    {
        $connections ??= new Connections($viewer);

        return $this->getMedia(self::Photos, ['status' => PhotoStatus::Approved->value])
            ->filter(fn (Media $photo): bool => $this->showsPhotoTo($viewer, $photo, 'blurred', $connections))
            ->map(function (Media $photo) use ($viewer, $connections): array {
                $isOpen = $this->showsPhotoTo($viewer, $photo, 'card', $connections);

                return [
                    'url' => route('photos.show', [$photo->uuid, $isOpen ? 'card' : 'blurred']),
                    'largeUrl' => $isOpen ? route('photos.show', [$photo->uuid, 'large']) : null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * What another member sees on a card. The score is set by the Matchmaker.
     *
     * @return array<string, mixed>
     */
    public function summaryFor(User $viewer, Connections $connections): array
    {
        return [
            'id' => $this->id,
            'firstName' => $this->user->firstName(),
            'gender' => $this->gender,
            'age' => $this->date_of_birth->age,
            'city' => $this->city,
            'occupation' => $this->occupation,
            'practice' => config("profile.options.religious_practice.{$this->religious_practice}"),
            'photo' => $this->photosFor($viewer, $connections)[0] ?? null,
            'interest' => $connections->statusWith($this),
            'isSaved' => $connections->hasFavorite($this),
            'score' => $this->getAttribute('match_score'),
        ];
    }

    /**
     * The main photo as the member sees it, also while it waits for review.
     */
    public function ownPhotoUrl(): ?string
    {
        $photo = $this->getFirstMedia(self::Photos);

        return $photo === null ? null : route('photos.show', [$photo->uuid, 'card']);
    }

    /**
     * All photos as the member sees them.
     *
     * @return list<array{id: string, url: string, status: string}>
     */
    public function ownPhotos(): array
    {
        return $this->getMedia(self::Photos)
            ->map(fn (Media $photo): array => [
                'id' => $photo->uuid,
                'url' => route('photos.show', [$photo->uuid, 'card']),
                'status' => $photo->getCustomProperty('status'),
            ])
            ->values()
            ->all();
    }

    /**
     * Save the changes. A finished profile goes to the review team, unless only its privacy or
     * the marriage questions changed. Those have fixed answers, so there is nothing to read.
     */
    public function saveAndReview(): void
    {
        $hasNewAnswers = array_diff(array_keys($this->getDirty()), ['photo_privacy', ...self::marriageQuestions()]) !== [];
        $wasWaiting = $this->status === ProfileStatus::Pending;

        if ($this->nextStep() === null && ($hasNewAnswers || $this->status === ProfileStatus::Draft)) {
            $this->sendForReview();
        }

        $this->save();

        if (! $wasWaiting && $this->status === ProfileStatus::Pending) {
            $this->alertTeam();
        }
    }

    /**
     * Tell the team that this profile is ready to be read. Before the identity check there is nothing to decide.
     */
    public function alertTeam(): void
    {
        if (! $this->needsIdentityCheck() || $this->identityCheck?->status === IdentityStatus::Waiting) {
            TeamAlert::profileWaiting($this)->send();
        }
    }

    /**
     * Put the profile on the list of the team. Does not save it.
     */
    public function sendForReview(): static
    {
        return $this->forceFill(['status' => ProfileStatus::Pending, 'submitted_at' => now(), 'rejection_reason' => null]);
    }

    /**
     * How complete the profile is, and what would still make it stronger.
     *
     * @return array{percent: int, missing: list<string>}
     */
    public function strength(): array
    {
        $parts = [
            ...$this->only(array_merge(...array_values(self::Steps))),
            'photo' => $this->getFirstMedia(self::Photos)?->uuid,
            'maslak' => $this->maslak,
            'plans' => implode('', $this->only(self::marriageQuestions())),
        ];

        // Wishes are chosen in the search, which opens after the approval.
        if ($this->status === ProfileStatus::Approved) {
            $parts['preferences'] = $this->preferences;
        }

        $missing = array_keys(array_filter($parts, blank(...)));

        return [
            'percent' => (int) floor((count($parts) - count($missing)) / count($parts) * 100),
            'missing' => array_values(array_intersect($missing, ['photo', 'preferences', 'plans', 'maslak'])),
        ];
    }

    /**
     * What the member looks for, in readable form.
     *
     * @return list<string>
     */
    public function preferenceLabels(): array
    {
        $wishes = $this->preferences ?? [];
        $from = $wishes['age_from'] ?? null;
        $to = $wishes['age_to'] ?? null;

        return array_values(array_filter([
            match (true) {
                $from !== null && $to !== null => "{$from} to {$to} years",
                $from !== null => "{$from} years or older",
                $to !== null => "Up to {$to} years",
                default => null,
            },
            isset($wishes['location']) ? "In or near {$wishes['location']}" : null,
            ...collect($wishes)->filter(fn (mixed $wish): bool => is_array($wish))
                ->flatMap(fn (array $answers, string $question): array => array_map(
                    fn (string $answer): ?string => config("profile.options.{$question}.{$answer}"), $answers,
                )),
        ]));
    }

    /**
     * Approved members this member can meet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, self $viewer): void
    {
        $query->where('status', ProfileStatus::Approved)
            ->where('is_visible', true)
            ->where('gender', $viewer->gender === 'female' ? 'male' : 'female')
            ->whereNotIn('user_id', self::blocks()->where('sender_id', $viewer->user_id)->select('recipient_id'))
            ->whereNotIn('user_id', self::blocks()->where('recipient_id', $viewer->user_id)->select('sender_id'));
    }

    /**
     * @return Builder<Friendship>
     */
    private static function blocks(): Builder
    {
        $type = (new User)->getMorphClass();

        return Friendship::query()->where('status', Status::BLOCKED)->where('sender_type', $type)->where('recipient_type', $type);
    }

    /**
     * The search filters.
     *
     * @param  Builder<self>  $query
     * @param  array<string, int|string|list<string>>  $filters
     */
    #[Scope]
    protected function fitting(Builder $query, array $filters): void
    {
        foreach ($filters as $filter => $value) {
            match ($filter) {
                'age_from' => $query->where('date_of_birth', '<', today()->subYearsNoOverflow($value)->addDay()->toDateString()),
                'age_to' => $query->where('date_of_birth', '>=', today()->subYearsNoOverflow($value + 1)->addDay()->toDateString()),
                'location' => $query->whereIn('city', self::townsNear($value)),
                'keyword' => $query->mentioning($value),
                default => $query->whereIn($filter, $value),
            };
        }
    }

    /**
     * Town, job or first name. A family name never matches, because members do not see it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function mentioning(Builder $query, string $keyword): void
    {
        $text = str_replace('%', '', $keyword);
        $isOneName = preg_match('/^[\p{L}\'’-]+$/u', $text) === 1;

        $query->where(fn (Builder $query): Builder => $query
            ->where('city', 'like', "{$text}%")
            ->orWhere('occupation', 'like', "%{$text}%")
            ->when($isOneName, fn (Builder $query): Builder => $query
                ->orWhereHas('user', fn (Builder $user): Builder => $user->where('name', 'like', "{$text}%"))));
    }

    /**
     * What the team can search for: full name, email or town.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matchingForTeam(Builder $query, string $search): void
    {
        $text = '%'.str_replace('%', '', $search).'%';

        $query->where(fn (Builder $query): Builder => $query
            ->where('city', 'like', $text)
            ->orWhereHas('user', fn (Builder $user): Builder => $user->whereAny(['name', 'email'], 'like', $text)));
    }

    /**
     * The town itself and the towns of its region.
     *
     * @return list<string>
     */
    public static function townsNear(string $city): array
    {
        foreach (config('profile.regions') as $towns) {
            if (in_array($city, $towns, true)) {
                return $towns;
            }
        }

        return [$city];
    }

    /**
     * New or changed profiles, and approved profiles with new photos.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waitingForReview(Builder $query): void
    {
        $query->where(fn (Builder $query): Builder => $query
            ->where('status', ProfileStatus::Pending)
            ->orWhere(fn (Builder $query): Builder => $query
                ->where('status', ProfileStatus::Approved)
                ->whereHas('media', fn (Builder $photos): Builder => $photos
                    ->where('collection_name', self::Photos)
                    ->where('custom_properties->status', PhotoStatus::Pending->value))));
    }

    /**
     * The given answers in readable form: question => answer.
     *
     * @return array<string, string>
     */
    public function answers(): array
    {
        $answers = [];

        foreach (config('profile.questions') as $question => $label) {
            $options = match ($question) {
                'height_cm' => self::heightOptions(),
                'hijab_or_beard' => config("profile.options.hijab_or_beard.{$this->gender}"),
                default => config("profile.options.{$question}", []),
            };

            if (filled($this->{$question})) {
                $answers[$label] = $options[$this->{$question}] ?? (string) $this->{$question};
            }
        }

        return $answers;
    }

    /**
     * The answers other members see. The UK status and "prefer not to say" stay with our team.
     * The marriage questions have their own place, beside the answers of the reader.
     *
     * @return array<string, string>
     */
    public function answersForMembers(): array
    {
        $hidden = array_filter([
            config('profile.questions.residency'),
            $this->maslak === 'private' ? config('profile.questions.maslak') : null,
            ...array_map(fn (string $question): string => config("profile.questions.{$question}"), self::marriageQuestions()),
        ]);

        return array_diff_key($this->answers(), array_flip($hidden));
    }

    /**
     * @return list<string>
     */
    public static function marriageQuestions(): array
    {
        return array_keys(config('profile.marriage_questions'));
    }

    /**
     * The first step that still misses an answer, or null when everything is filled in.
     */
    public function nextStep(): ?string
    {
        foreach (self::Steps as $step => $answers) {
            if (in_array(null, $this->only($answers), true)) {
                return $step;
            }
        }

        return null;
    }

    /**
     * Heights from 4′ 6″ to 6′ 11″.
     *
     * @return array<int, string>
     */
    public static function heightOptions(): array
    {
        return collect(range(54, 83))
            ->mapWithKeys(fn (int $inches): array => [
                (int) round($inches * 2.54) => intdiv($inches, 12).'′ '.($inches % 12).'″ ('.round($inches * 2.54).' cm)',
            ])
            ->all();
    }
}
