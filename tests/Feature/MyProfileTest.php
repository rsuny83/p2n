<?php

namespace Tests\Feature;

use App\Enums\ProfileStatus;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class MyProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_finished_profile_is_shown_and_opens_filled_in_for_editing(): void
    {
        $profile = Profile::factory()->approved()->create(['date_of_birth' => '1996-04-09', 'about_me' => 'My own words about my family and my work.']);
        $this->actingAs($profile->user);

        $this->get(route('my-profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('MyProfile/Show')
            ->where('profile.aboutMe', $profile->about_me)
            ->has('answers.Prayer'));

        $this->get(route('my-profile.edit'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('MyProfile/Edit')
            ->where('profile.date_of_birth', '1996-04-09')
            ->where('profile.marital_status', $profile->marital_status)
            ->where('profile.about_me', $profile->about_me));
    }

    public function test_unfinished_profiles_and_staff_are_sent_elsewhere(): void
    {
        foreach ([Profile::factory()->draft()->create()->user, User::factory()->create()] as $user) {
            $this->actingAs($user);

            $this->get(route('my-profile.show'))->assertRedirect(route('profile-builder.edit'));
            $this->get(route('my-profile.edit'))->assertRedirect(route('profile-builder.edit'));
        }

        $this->put(route('my-profile.update'), [])->assertForbidden();
    }

    public function test_all_answers_are_saved_together_and_reviewed_again(): void
    {
        $profile = Profile::factory()->approved()->create(['gender' => 'male', 'hijab_or_beard' => 'full_beard']);
        $this->actingAs($profile->user);

        $this->put(route('my-profile.update'), $this->answers($profile, ['city' => 'Batley', 'prayer' => 'most', 'gender' => 'female']))
            ->assertSessionHasNoErrors()->assertRedirect(route('my-profile.show'));

        $profile->refresh();
        $this->assertSame(['Batley', 'most', 'male'], [$profile->city, $profile->prayer, $profile->gender]);
        $this->assertSame(ProfileStatus::Pending, $profile->status);
    }

    public function test_saving_without_new_answers_or_with_other_photo_privacy_keeps_the_approval(): void
    {
        $profile = Profile::factory()->approved()->create();
        $this->actingAs($profile->user);

        $this->put(route('my-profile.update'), $this->answers($profile))->assertSessionHasNoErrors();
        $this->put(route('my-profile.update'), $this->answers($profile, ['photo_privacy' => 'nobody']))->assertSessionHasNoErrors();

        $this->assertSame(ProfileStatus::Approved, $profile->refresh()->status);
        $this->assertSame('nobody', $profile->photo_privacy);
    }

    public function test_every_part_is_validated(): void
    {
        $profile = Profile::factory()->approved()->create();

        $this->actingAs($profile->user)->put(route('my-profile.update'), $this->answers($profile, [
            'date_of_birth' => now()->subYears(17)->toDateString(), 'city' => '', 'education' => 'wizard', 'prayer' => '', 'photo_privacy' => 'x', 'about_me' => 'Short',
        ]))->assertSessionHasErrors(['date_of_birth', 'city', 'education', 'prayer', 'photo_privacy', 'about_me']);
    }

    public function test_a_birthday_that_is_not_a_text_is_refused(): void
    {
        $this->actingAs(Profile::factory()->approved()->create()->user);

        foreach ([1.0E+20, ['1990-01-01']] as $birthday) {
            $this->putJson(route('my-profile.update'), ['date_of_birth' => $birthday])->assertJsonValidationErrorFor('date_of_birth');
        }
    }

    public function test_a_hidden_profile_disappears_and_can_come_back(): void
    {
        $bride = Profile::factory()->approved()->create(['gender' => 'female']);
        $groom = Profile::factory()->approved()->create(['gender' => 'male']);

        foreach ([[false, 0, 404], [true, 1, 200]] as [$isVisible, $found, $status]) {
            $this->actingAs($bride->user)->patch(route('member-choices.update'), ['is_visible' => $isVisible])->assertSessionHasNoErrors();
            $this->assertSame(ProfileStatus::Approved, $bride->fresh()->status);

            $this->actingAs($groom->user)->get(route('members.index'))->assertInertia(fn (AssertableInertia $page) => $page->has('members.data', $found));
            $this->get(route('members.show', $bride))->assertStatus($status);
        }
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function answers(Profile $profile, array $changes = []): array
    {
        return [
            ...$profile->only(['city', 'residency', 'maslak', ...array_merge(...array_values(Profile::Steps))]),
            'date_of_birth' => $profile->date_of_birth->toDateString(),
            ...$changes,
        ];
    }
}
