<?php

namespace Tests\Feature\Admin;

use App\Models\MatchSuggestion;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\MemberActivity;
use App\Settings\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class MatchSuggestionTest extends TestCase
{
    use RefreshDatabase;

    private Profile $groom;

    private Profile $bride;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutDefer();
        Notification::fake();
        $this->groom = Profile::factory()->approved()->create(['gender' => 'male']);
        $this->bride = Profile::factory()->approved()->create(['gender' => 'female']);
    }

    public function test_only_the_team_can_suggest_matches(): void
    {
        $this->actingAs($this->groom->user->assignRole('member'));

        $this->get(route('admin.suggestions.index'))->assertForbidden();
        $this->suggest()->assertForbidden();

        $this->assertDatabaseEmpty('match_suggestions');
    }

    public function test_the_page_shows_only_people_the_member_can_be_introduced_to(): void
    {
        $contact = Profile::factory()->approved()->create(['gender' => 'female']);
        $contact->user->befriend($this->groom->user);
        $blocked = Profile::factory()->approved()->create(['gender' => 'female']);
        $blocked->user->blockFriend($this->groom->user);
        Profile::factory()->approved()->create(['gender' => 'female', 'is_visible' => false]);
        Profile::factory()->create(['gender' => 'female']);
        $this->actingAsAdmin();

        $this->get(route('admin.suggestions.index', ['member' => $this->groom->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/Suggestions/Index')
            ->where('member.id', $this->groom->id)
            ->has('matches', 1)
            ->where('matches.0.id', $this->bride->id)
            ->has('matches.0.score')
            ->has('matches.0.reasons.0.percent'));
    }

    public function test_both_people_see_a_suggestion_first_and_get_an_email(): void
    {
        app(SiteSettings::class)->fill(['minimum_match_score' => 100])->save();
        $this->actingAsAdmin();

        $this->suggest(['note' => 'You live close to each other.'])->assertSessionHasNoErrors()->assertRedirect();

        foreach ([[$this->groom, $this->bride], [$this->bride, $this->groom]] as [$receiver, $suggested]) {
            Notification::assertSentTo($receiver->user, fn (MemberActivity $email): bool => $email->subject === "Our team suggests {$suggested->user->firstName()}");
            $this->actingAs($receiver->user)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
                ->where('matches.0.id', $suggested->id)
                ->where('matches.0.suggestion.note', 'You live close to each other.'));
        }
    }

    public function test_a_suggestion_comes_before_a_better_score(): void
    {
        app(SiteSettings::class)->fill(['minimum_match_score' => 0])->save();
        $twin = Profile::factory()->approved()->create([...$this->groom->only('date_of_birth', 'city', 'marital_status', 'children', 'education', 'religious_practice', 'relocate'), 'gender' => 'female']);
        MatchSuggestion::introduce($this->groom, $this->bride, User::factory()->create(), null);

        $this->actingAs($this->groom->user)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('matches.0.id', $this->bride->id)
            ->where('matches.1.id', $twin->id)
            ->where('matches.1.suggestion', null));
    }

    public function test_members_who_switched_the_emails_off_get_none(): void
    {
        $this->groom->forceFill(['email_interests' => false])->save();
        $this->actingAsAdmin();

        $this->suggest();

        Notification::assertSentTo($this->groom->user, fn (MemberActivity $notice, array $channels): bool => $channels === ['database']);
        Notification::assertSentTo($this->bride->user, fn (MemberActivity $notice, array $channels): bool => $channels === ['database', 'mail']);
    }

    public function test_the_same_or_an_unsuitable_pair_cannot_be_suggested(): void
    {
        $this->actingAsAdmin();
        $this->suggest();

        $this->suggest()->assertSessionHasErrors('match');
        $this->suggest(['match' => Profile::factory()->approved()->create(['gender' => 'male'])->id])->assertSessionHasErrors('match');
        $this->suggest(['match' => Profile::factory()->create(['gender' => 'female'])->id])->assertSessionHasErrors('match');
        $this->suggest(['note' => str_repeat('a', 301)])->assertSessionHasErrors('note');

        $this->assertDatabaseCount('match_suggestions', 2);
    }

    public function test_a_member_can_say_not_for_me_without_changing_the_other_side(): void
    {
        app(SiteSettings::class)->fill(['minimum_match_score' => 0])->save();
        MatchSuggestion::introduce($this->groom, $this->bride, User::factory()->create(), null);

        $this->actingAs($this->groom->user)->delete(route('suggestions.destroy', $this->bride))->assertRedirect();

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->has('matches', 0));
        $this->actingAs($this->bride->user)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('matches.0.id', $this->groom->id));
        $this->actingAsAdmin();
        $this->get(route('admin.suggestions.index'))->assertInertia(fn (AssertableInertia $page) => $page->where('recent.0.outcome', 'declined'));
    }

    public function test_nobody_can_dismiss_or_name_somebody_who_was_not_suggested(): void
    {
        $this->actingAs($this->groom->user)->delete(route('suggestions.destroy', $this->bride))->assertNotFound();
    }

    public function test_the_team_sees_what_became_of_a_suggestion(): void
    {
        MatchSuggestion::introduce($this->groom, $this->bride, User::factory()->create(), null);
        $this->actingAsAdmin();
        $outcome = fn (string $expected) => $this->get(route('admin.suggestions.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('recent', 1)->where('recent.0.outcome', $expected));

        $outcome('waiting');
        $this->groom->user->befriend($this->bride->user);
        $outcome('interest');
        $this->bride->user->acceptFriendRequest($this->groom->user);
        $outcome('mutual');
    }

    public function test_suggestions_go_when_an_account_is_deleted(): void
    {
        MatchSuggestion::introduce($this->groom, $this->bride, User::factory()->create(), null);

        $this->groom->user->delete();

        $this->assertDatabaseEmpty('match_suggestions');
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('admin'));
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function suggest(array $changes = []): TestResponse
    {
        return $this->post(route('admin.suggestions.store'), ['member' => $this->groom->id, 'match' => $this->bride->id, 'note' => '', ...$changes]);
    }
}
