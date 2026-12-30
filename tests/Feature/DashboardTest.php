<?php

namespace Tests\Feature;

use App\Enums\ProfileStatus;
use App\Models\Profile;
use App\Models\Report;
use App\Models\User;
use App\Settings\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_members_see_only_matches_above_the_minimum_score(): void
    {
        $same = ['date_of_birth' => now()->subYears(28), 'city' => 'Leeds', 'marital_status' => 'never_married', 'children' => 'none', 'education' => 'bachelors', 'religious_practice' => 'practising', 'relocate' => 'no'];
        $match = Profile::factory()->approved()->create([...$same, 'gender' => 'female']);
        Profile::factory()->approved()->create([...$same, 'gender' => 'female', 'date_of_birth' => now()->subYears(52), 'city' => 'Exeter', 'children' => 'with_me', 'marital_status' => 'divorced', 'religious_practice' => 'learning', 'education' => 'gcse']);
        $viewer = Profile::factory()->approved()->create([...$same, 'gender' => 'male']);

        $this->actingAs($viewer->user)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard')
            ->where('matchCount', 1)
            ->where('matches.0.id', $match->id)
            ->where('matches.0.score', 100)
            ->has('matches.0.reasons.0.percent'));

        app(SiteSettings::class)->fill(['minimum_match_score' => 0])->save();

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('matchCount', 2));
    }

    public function test_people_who_wait_for_an_answer_and_conversations_are_on_the_dashboard(): void
    {
        $viewer = Profile::factory()->approved()->create(['gender' => 'male']);
        [$waiting, $partner, $hidden] = Profile::factory()->approved()->count(3)->create(['gender' => 'female']);
        $waiting->user->befriend($viewer->user);
        $hidden->user->befriend($viewer->user);
        $hidden->forceFill(['is_visible' => false])->save();
        $partner->user->befriend($viewer->user);
        $viewer->user->acceptFriendRequest($partner->user);
        app(SiteSettings::class)->fill(['minimum_match_score' => 0])->save();

        $this->actingAs($viewer->user)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('admirers', 1)
            ->where('admirers.0.id', $waiting->id)
            ->where('admirers.0.interest', 'received')
            ->has('conversations', 1)
            ->where('conversations.0.id', $partner->id)
            ->where('matches', []));
    }

    public function test_members_who_are_not_approved_get_no_matches(): void
    {
        Profile::factory()->approved()->create(['gender' => 'female']);

        $this->actingAs(Profile::factory()->create(['gender' => 'male'])->user)->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('matchCount', 0)->where('matches', []));
    }

    public function test_profile_strength_names_what_is_missing(): void
    {
        $profile = Profile::factory()->create(['maslak' => null, 'preferences' => ['age_from' => 25, 'age_to' => 30, 'children' => ['none']]]);

        $this->actingAs($profile->user)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('profile.strength.missing', ['photo', 'maslak', 'plans'])
            ->where('profile.strength.percent', fn (int $percent): bool => $percent > 50 && $percent < 100)
            ->where('wishes', ['25 to 30 years', 'No children']));
    }

    public function test_staff_see_the_queue_and_the_sign_ups_instead(): void
    {
        Profile::factory()->create(['created_at' => now()->subDays(20)]);
        $waiting = Profile::factory()->create(['submitted_at' => now()->subDay()]);
        Profile::factory()->approved()->create();
        Profile::factory()->draft()->create();

        $this->actingAs(User::factory()->create()->assignRole('admin'))->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/Dashboard')
            ->where('counts', ['waiting' => 2, 'approved' => 1, 'unfinished' => 1, 'newPhotos' => 0])
            ->where('waiting', ['admin.reviews.index' => 2, 'admin.reports.index' => 0])
            ->where('queue.0.id', $waiting->id)
            ->has('signUps', 14)
            ->where('signUps.13.count', 3));
    }

    public function test_staff_approve_from_the_dashboard_only_when_nothing_else_needs_a_look(): void
    {
        $profile = Profile::factory()->create();
        $report = Report::create(['reporter_id' => User::factory()->create()->id, 'reported_id' => $profile->user_id, 'reason' => 'fake']);
        $this->actingAs(User::factory()->create()->assignRole('admin'));

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('queue.0.mayApprove', false)->where('queue.0.tasks', ['No identity check yet'])
            ->where('reports.0.id', $report->id)->where('newest.0.id', $profile->id));

        app(SiteSettings::class)->fill(['require_identity_check' => false])->save();
        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('queue.0.mayApprove', true)->where('queue.0.tasks', []));

        $this->from(route('dashboard'))->put(route('admin.reviews.update', $profile), ['version' => $profile->fresh()->updated_at->getTimestamp(), 'decision' => 'approved', 'photos' => [], 'stays' => true])
            ->assertRedirect(route('dashboard'));
        $this->assertSame(ProfileStatus::Approved, $profile->fresh()->status);
    }

    public function test_a_user_without_profile_or_role_still_gets_a_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Dashboard')->where('profile', null));
    }
}
