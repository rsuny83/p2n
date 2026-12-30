<?php

namespace Tests\Feature;

use App\Enums\ProfileStatus;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_completes_every_step_and_the_profile_goes_to_review(): void
    {
        $profile = Profile::factory()->draft()->create(['gender' => 'male']);
        $this->actingAs($profile->user);

        $this->get(route('profile-builder.edit'))->assertRedirect(route('profile-builder.edit', 'background'));

        $this->put(route('profile-builder.update', 'background'), [
            'marital_status' => 'never_married', 'children' => 'none', 'ethnicity' => 'pakistani',
            'height_cm' => 178, 'education' => 'bachelors', 'occupation' => 'Teacher', 'residency' => '',
        ])->assertRedirect(route('profile-builder.edit', 'faith'));

        $this->put(route('profile-builder.update', 'faith'), [
            'religious_practice' => 'practising', 'prayer' => 'five_daily', 'maslak' => '',
            'hijab_or_beard' => 'full_beard', 'smoking' => 'no', 'relocate' => 'open',
        ])->assertRedirect(route('profile-builder.edit', 'plans'));

        $this->put(route('profile-builder.update', 'plans'), ['future_children' => 'yes'])
            ->assertRedirect(route('profile-builder.edit', 'photos'));

        $this->put(route('profile-builder.update', 'photos'), ['photo_privacy' => 'nobody'])
            ->assertRedirect(route('profile-builder.edit', 'words'));

        $this->assertSame(ProfileStatus::Draft, $profile->refresh()->status);

        $this->put(route('profile-builder.update', 'words'), $this->words())->assertRedirect(route('identity-check.show'));

        $this->assertSame(ProfileStatus::Pending, $profile->refresh()->status);
        $this->assertNotNull($profile->submitted_at);
    }

    public function test_member_continues_at_the_first_unfinished_step(): void
    {
        $profile = Profile::factory()->create(['prayer' => null]);

        $this->actingAs($profile->user)->get(route('profile-builder.edit'))->assertRedirect(route('profile-builder.edit', 'faith'));
    }

    public function test_an_approved_profile_is_reviewed_again_only_after_a_change(): void
    {
        $profile = Profile::factory()->create(['status' => ProfileStatus::Approved, ...$this->words()]);
        $this->actingAs($profile->user);

        $this->put(route('profile-builder.update', 'words'), $this->words());
        $this->assertSame(ProfileStatus::Approved, $profile->refresh()->status);

        $this->put(route('profile-builder.update', 'words'), [...$this->words(), 'about_me' => str_repeat('A new text about me. ', 5)]);
        $this->assertSame(ProfileStatus::Pending, $profile->refresh()->status);
    }

    public function test_changing_only_photo_privacy_keeps_the_approval(): void
    {
        $profile = Profile::factory()->create(['status' => ProfileStatus::Approved, 'photo_privacy' => 'members']);

        $this->actingAs($profile->user)->put(route('profile-builder.update', 'photos'), ['photo_privacy' => 'nobody']);

        $this->assertSame('nobody', $profile->refresh()->photo_privacy);
        $this->assertSame(ProfileStatus::Approved, $profile->status);
    }

    public function test_hijab_and_beard_answers_follow_the_gender(): void
    {
        $profile = Profile::factory()->draft()->create(['gender' => 'female']);

        $this->actingAs($profile->user)
            ->put(route('profile-builder.update', 'faith'), ['hijab_or_beard' => 'full_beard'])
            ->assertSessionHasErrors('hijab_or_beard');
    }

    #[DataProvider('contactDetails')]
    public function test_contact_details_are_refused_in_profile_text(string $detail): void
    {
        $profile = Profile::factory()->draft()->create();

        $this->actingAs($profile->user)
            ->put(route('profile-builder.update', 'words'), [...$this->words(), 'about_me' => $this->words()['about_me']." {$detail}"])
            ->assertSessionHasErrors('about_me');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function contactDetails(): array
    {
        return [
            'phone' => ['Ring me on 07700 900 123'],
            'international phone' => ['+44 (0)7700-900123'],
            'email' => ['me@example.com'],
            'link' => ['https://example.com/me'],
            'social handle' => ['insta @my_handle'],
        ];
    }

    public function test_dashboard_tells_the_member_what_is_next(): void
    {
        $profile = Profile::factory()->draft()->create();

        $this->actingAs($profile->user)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard')
            ->where('profile.status', 'draft')
            ->where('profile.nextStep', 'background'));
    }

    public function test_staff_without_a_profile_cannot_open_or_save_one(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('profile-builder.edit'))->assertRedirect(route('dashboard'));
        $this->put(route('profile-builder.update', 'words'), $this->words())->assertForbidden();
    }

    /**
     * @return array{about_me: string, looking_for: string}
     */
    private function words(): array
    {
        return [
            'about_me' => 'I was born in 1995 and grew up in Leeds with two brothers. I enjoy long walks.',
            'looking_for' => 'Someone kind who takes prayer seriously and wants a calm home, aged 25 to 32.',
        ];
    }
}
