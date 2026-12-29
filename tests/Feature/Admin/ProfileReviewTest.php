<?php

namespace Tests\Feature\Admin;

use App\Enums\PhotoStatus;
use App\Enums\ProfileStatus;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\ProfileReviewed;
use App\Settings\MailSettings;
use App\Settings\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class ProfileReviewTest extends TestCase
{
    use RefreshDatabase;

    private const string Reason = 'Please use a clear and recent photo.';

    protected function setUp(): void
    {
        parent::setUp();

        // IdentityCheckTest covers this rule.
        app(SiteSettings::class)->fill(['require_identity_check' => false])->save();
    }

    public function test_members_cannot_open_or_decide_reviews(): void
    {
        $profile = Profile::factory()->create();
        $this->actingAs($profile->user->assignRole('member'));

        $this->get(route('admin.reviews.index'))->assertForbidden();
        $this->get(route('admin.reviews.show', $profile))->assertForbidden();
        $this->put(route('admin.reviews.update', $profile), $this->decision($profile))->assertForbidden();
    }

    public function test_waiting_list_has_new_profiles_and_approved_ones_with_new_photos(): void
    {
        Storage::fake('photos');
        $new = Profile::factory()->create(['submitted_at' => now()->subDay()]);
        $withNewPhoto = Profile::factory()->create(['status' => ProfileStatus::Approved]);
        $this->addPhoto($withNewPhoto);
        $this->addPhoto(Profile::factory()->create(['status' => ProfileStatus::Approved]), PhotoStatus::Approved);
        Profile::factory()->create(['status' => ProfileStatus::Rejected]);
        Profile::factory()->draft()->create();

        $this->actingAsAdmin()->get(route('admin.reviews.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('counts', ['waiting' => 2, 'approved' => 2, 'rejected' => 1])
            ->where('profiles.data.0.id', $new->id)
            ->where('profiles.data.1.id', $withNewPhoto->id)
            ->where('profiles.data.1.newPhotos', 1)
            ->has('profiles.data', 2));
    }

    public function test_the_team_can_search_by_name_email_and_town(): void
    {
        $approved = Profile::factory()->approved()->for(User::factory()->create(['name' => 'Aisha Khan', 'email' => 'aisha@example.com']))->create(['city' => 'Exeter']);
        Profile::factory()->approved()->for(User::factory()->create(['name' => 'Hana Mirza', 'email' => 'hana@example.com']))->create(['city' => 'Leeds']);
        $this->actingAsAdmin();

        foreach (['khan', 'aisha@', 'exeter'] as $search) {
            $this->get(route('admin.reviews.index', ['search' => $search]))->assertInertia(fn (AssertableInertia $page) => $page
                ->where('filter', 'approved')
                ->where('counts', ['waiting' => 0, 'approved' => 1, 'rejected' => 0])
                ->where('profiles.data.0.id', $approved->id));
        }
    }

    public function test_admin_reads_the_answers_but_drafts_stay_private(): void
    {
        $profile = Profile::factory()->create(['gender' => 'female', 'hijab_or_beard' => 'hijab', 'maslak' => null]);

        $this->actingAsAdmin()->get(route('admin.reviews.show', $profile))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('answers', fn ($answers): bool => $answers['Hijab or beard'] === 'I wear hijab' && ! isset($answers['Maslak'])));

        $this->get(route('admin.reviews.show', Profile::factory()->draft()->create()))->assertNotFound();
    }

    public function test_approval_is_saved_and_the_member_hears_about_it(): void
    {
        Notification::fake();
        $profile = Profile::factory()->create();

        $this->actingAsAdmin()->put(route('admin.reviews.update', $profile), $this->decision($profile))
            ->assertRedirect(route('admin.reviews.index'));

        $this->assertSame(ProfileStatus::Approved, $profile->refresh()->status);
        $this->assertSame(auth()->id(), $profile->reviewed_by);
        Notification::assertSentTo($profile->user, ProfileReviewed::class, fn (ProfileReviewed $notification): bool => $notification->decision === ProfileStatus::Approved);
    }

    public function test_rejection_needs_a_reason_that_the_member_sees_until_they_send_a_change(): void
    {
        Notification::fake();
        $profile = Profile::factory()->create();
        $this->actingAsAdmin();

        $this->put(route('admin.reviews.update', $profile), $this->decision($profile, ['decision' => 'rejected']))->assertSessionHasErrors('reason');
        $this->put(route('admin.reviews.update', $profile), $this->decision($profile, ['decision' => 'rejected', 'reason' => self::Reason]));

        Notification::assertSentTo($profile->user, ProfileReviewed::class, fn (ProfileReviewed $notification): bool => str_contains($notification->toMail($profile->user)->render(), self::Reason));

        $this->actingAs($profile->user->refresh())->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('profile.rejectionReason', self::Reason));

        $this->put(route('profile-builder.update', 'words'), ['about_me' => str_repeat('A better text about me. ', 4), 'looking_for' => str_repeat('Someone kind and calm. ', 4)]);

        $this->assertSame(ProfileStatus::Pending, $profile->refresh()->status);
        $this->assertNull($profile->rejection_reason);
    }

    public function test_photos_are_judged_apart_from_an_approved_profile(): void
    {
        Storage::fake('photos');
        Notification::fake();
        $profile = Profile::factory()->create(['status' => ProfileStatus::Approved]);
        [$good, $bad] = [$this->addPhoto($profile), $this->addPhoto($profile)];

        $this->actingAsAdmin()->put(route('admin.reviews.update', $profile), $this->decision($profile, [
            'decision' => null,
            'photos' => [$good->uuid => 'approved', $bad->uuid => 'rejected'],
            'reason' => self::Reason,
        ]))->assertSessionHasNoErrors();

        $this->assertSame('approved', $good->refresh()->getCustomProperty('status'));
        $this->assertSame('rejected', $bad->refresh()->getCustomProperty('status'));
        $this->assertSame(ProfileStatus::Approved, $profile->refresh()->status);
        Notification::assertSentTo($profile->user, ProfileReviewed::class, fn (ProfileReviewed $notification): bool => $notification->decision === null && $notification->rejectedPhotos === 1);
    }

    public function test_photos_of_another_member_are_refused(): void
    {
        Storage::fake('photos');
        $profile = Profile::factory()->create();
        $other = $this->addPhoto(Profile::factory()->create());

        $this->actingAsAdmin()->put(route('admin.reviews.update', $profile), $this->decision($profile, ['photos' => [$other->uuid => 'approved']]))
            ->assertSessionHasErrors('photos');

        $this->assertSame('pending', $other->refresh()->getCustomProperty('status'));
    }

    public function test_a_profile_that_changed_meanwhile_is_not_approved(): void
    {
        $profile = Profile::factory()->create();
        $decision = $this->decision($profile);
        $this->travel(1)->minute();
        $profile->update(['about_me' => 'A completely different text that nobody has read yet.']);

        $this->actingAsAdmin()->put(route('admin.reviews.update', $profile), $decision)->assertSessionHasErrors('decision');

        $this->assertSame(ProfileStatus::Pending, $profile->refresh()->status);
    }

    public function test_the_decision_is_kept_when_the_email_cannot_be_sent(): void
    {
        app(MailSettings::class)->fill(['host' => '127.0.0.1', 'port' => 2525, 'from_address' => 'a@example.com'])->save();
        $profile = Profile::factory()->create();

        $this->actingAsAdmin()->put(route('admin.reviews.update', $profile), $this->decision($profile))
            ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'could not be sent'));

        $this->assertSame(ProfileStatus::Approved, $profile->refresh()->status);
    }

    private function actingAsAdmin(): static
    {
        return $this->actingAs(User::factory()->create()->assignRole('admin'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function decision(Profile $profile, array $overrides = []): array
    {
        return ['version' => $profile->updated_at->getTimestamp(), 'decision' => 'approved', 'photos' => [], 'reason' => '', ...$overrides];
    }

    private function addPhoto(Profile $profile, PhotoStatus $status = PhotoStatus::Pending): Media
    {
        return $profile->addMedia(UploadedFile::fake()->image('me.jpg', 800, 1000))
            ->withCustomProperties(['status' => $status->value])
            ->toMediaCollection(Profile::Photos);
    }
}
