<?php

namespace Tests\Feature;

use App\Enums\IdentityStatus;
use App\Enums\ProfileStatus;
use App\Models\IdentityCheck;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\ProfileReviewed;
use App\Settings\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class IdentityCheckTest extends TestCase
{
    use RefreshDatabase;

    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('identity');
        Notification::fake();
        $this->profile = Profile::factory()->create();
        $this->profile->user->assignRole('member');
    }

    public function test_a_member_sends_a_picture_that_is_stored_encrypted(): void
    {
        $this->sendPicture()->assertRedirect(route('identity-check.show'));

        $check = $this->profile->identityCheck()->sole();
        $stored = Storage::disk('identity')->get($check->path);
        $this->assertFalse(@getimagesizefromstring($stored));
        $this->assertSame(600, getimagesizefromstring($check->picture())[0]);
        $this->actingAs($this->profile->user->fresh())->get(route('identity-check.show'))->assertInertia(fn (AssertableInertia $page) => $page->where('check.status', 'waiting')->missing('check.path'));

        $this->sendPicture();
        $this->assertCount(1, Storage::disk('identity')->files());
    }

    public function test_wrong_files_and_unfinished_profiles_are_refused(): void
    {
        $this->actingAs($this->profile->user);
        $this->post(route('identity-check.store'), ['kind' => 'gym_card', 'picture' => UploadedFile::fake()->create('passport.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors(['kind', 'picture']);

        $draft = Profile::factory()->draft()->create();
        $this->actingAs($draft->user)->get(route('identity-check.show'))->assertRedirect(route('profile-builder.edit'));
        $this->sendPicture($draft)->assertForbidden();

        $this->assertDatabaseEmpty('identity_checks');
    }

    public function test_only_the_review_team_opens_the_picture(): void
    {
        $this->sendPicture();
        $url = route('admin.reviews.identity', $this->profile);

        $this->get($url)->assertForbidden();
        $this->actingAs(Profile::factory()->approved()->create()->user->assignRole('member'))->get($url)->assertForbidden();

        $picture = $this->actingAsAdmin()->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertStringContainsString('no-store', $picture->headers->get('Cache-Control'));
    }

    public function test_a_profile_is_approved_only_with_an_accepted_check(): void
    {
        $this->actingAsAdmin();
        $this->decide(['decision' => 'approved'])->assertSessionHasErrors('identity');

        $this->sendPicture();
        $this->actingAsAdmin();
        $this->decide(['decision' => 'approved'])->assertSessionHasErrors('identity');
        $this->decide(['decision' => 'approved', 'identity' => 'rejected', 'reason' => 'Please take it again.'])->assertSessionHasErrors('identity');
        $this->assertSame(ProfileStatus::Pending, $this->profile->fresh()->status);

        $this->decide(['decision' => 'approved', 'identity' => 'accepted'])->assertSessionHasNoErrors();
        $this->assertSame(ProfileStatus::Approved, $this->profile->fresh()->status);
        $this->assertSame(IdentityStatus::Accepted, $this->profile->identityCheck()->sole()->status);
    }

    public function test_the_picture_is_deleted_after_the_decision(): void
    {
        foreach (['accepted', 'rejected'] as $decision) {
            $this->sendPicture();
            $this->actingAsAdmin();
            $this->decide(['identity' => $decision, 'reason' => 'Please take it again.'])->assertSessionHasNoErrors();

            $this->assertSame([], Storage::disk('identity')->files());
            $this->get(route('admin.reviews.identity', $this->profile))->assertNotFound();
            $this->profile->identityCheck()->update(['status' => 'waiting']);
        }
    }

    public function test_a_member_hears_why_a_new_picture_is_needed(): void
    {
        $this->sendPicture();
        $this->actingAsAdmin();
        $this->decide(['identity' => 'rejected'])->assertSessionHasErrors('reason');
        $this->decide(['identity' => 'rejected', 'reason' => 'The code is not readable.'])->assertSessionHasNoErrors();

        Notification::assertSentTo($this->profile->user, ProfileReviewed::class, fn (ProfileReviewed $mail): bool => $mail->toMail($this->profile->user)->actionUrl === route('identity-check.show'));
        $this->assertSame(ProfileStatus::Pending, $this->profile->fresh()->status);

        $this->actingAs($this->profile->user)->get(route('identity-check.show'))->assertInertia(fn (AssertableInertia $page) => $page->where('check.note', 'The code is not readable.'));
        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('profile.identity', 'rejected'));
        $this->sendPicture()->assertSessionHasNoErrors();
    }

    public function test_a_new_picture_brings_a_profile_back_that_was_refused_with_it(): void
    {
        $this->sendPicture();
        $this->actingAsAdmin();
        $this->decide(['decision' => 'rejected', 'identity' => 'rejected', 'reason' => 'The code is not readable.'])->assertSessionHasNoErrors();
        $this->assertSame(ProfileStatus::Rejected, $this->profile->fresh()->status);

        $this->sendPicture()->assertSessionHasNoErrors();

        $this->assertSame(ProfileStatus::Pending, $this->profile->fresh()->status);
        $this->assertNull($this->profile->fresh()->rejection_reason);
        $this->actingAsAdmin()->get(route('admin.reviews.index'))->assertInertia(fn (AssertableInertia $page) => $page->where('profiles.data.0.id', $this->profile->id));
    }

    public function test_the_first_picture_does_not_answer_what_the_team_asked_about_the_profile(): void
    {
        $this->profile->forceFill(['status' => ProfileStatus::Rejected, 'rejection_reason' => 'Please write more.'])->save();
        $this->sendPicture()->assertSessionHasNoErrors();

        $this->assertSame(ProfileStatus::Rejected, $this->profile->fresh()->status);
    }

    public function test_the_super_admin_can_switch_the_rule_off(): void
    {
        app(SiteSettings::class)->fill(['require_identity_check' => false])->save();

        $this->actingAs($this->profile->user)->get(route('identity-check.show'))->assertNotFound();
        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('profile.identity', null));

        $this->actingAsAdmin();
        $this->decide(['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame(ProfileStatus::Approved, $this->profile->fresh()->status);
    }

    public function test_another_name_or_birthday_needs_a_new_check(): void
    {
        foreach (['name', 'birthday'] as $change) {
            $this->profile->identityCheck()->delete();
            IdentityCheck::factory()->for($this->profile)->accepted()->create();
            $change === 'name'
                ? $this->profile->user->fresh()->update(['name' => 'Somebody Else'])
                : $this->profile->fresh()->update(['date_of_birth' => '1990-01-01']);

            $this->assertDatabaseEmpty('identity_checks');
        }
    }

    public function test_the_picture_goes_with_the_account(): void
    {
        $this->sendPicture();

        $this->profile->user->fresh()->delete();

        $this->assertSame([], Storage::disk('identity')->files());
        $this->assertDatabaseEmpty('identity_checks');
    }

    public function test_other_members_see_that_somebody_is_checked(): void
    {
        $viewer = Profile::factory()->approved()->create(['gender' => 'male']);
        $member = Profile::factory()->approved()->create(['gender' => 'female']);
        $this->actingAs($viewer->user->assignRole('member'));

        $this->get(route('members.show', $member))->assertInertia(fn (AssertableInertia $page) => $page->where('member.isIdentityChecked', false));
        IdentityCheck::factory()->for($member)->accepted()->create();
        $this->get(route('members.show', $member))->assertInertia(fn (AssertableInertia $page) => $page->where('member.isIdentityChecked', true));
    }

    private function sendPicture(?Profile $profile = null): TestResponse
    {
        return $this->actingAs(($profile ?? $this->profile)->user->fresh())
            ->post(route('identity-check.store'), ['kind' => 'selfie', 'picture' => UploadedFile::fake()->image('me.jpg', 600, 800)]);
    }

    private function actingAsAdmin(): static
    {
        return $this->actingAs(User::factory()->create()->assignRole('admin'));
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    private function decide(array $answers): TestResponse
    {
        return $this->put(route('admin.reviews.update', $this->profile), ['version' => $this->profile->fresh()->updated_at->getTimestamp(), ...$answers]);
    }
}
