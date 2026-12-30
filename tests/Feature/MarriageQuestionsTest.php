<?php

namespace Tests\Feature;

use App\Enums\ProfileStatus;
use App\Models\Profile;
use App\Services\Matchmaker;
use App\Settings\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class MarriageQuestionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_step_can_be_skipped_or_answered_in_part(): void
    {
        $profile = Profile::factory()->draft()->create();
        $this->actingAs($profile->user);

        $this->get(route('profile-builder.edit', 'plans'))->assertInertia(fn (AssertableInertia $page) => $page->has('marriageQuestions', 8));
        $this->put(route('profile-builder.update', 'plans'), [])->assertRedirect(route('profile-builder.edit', 'photos'));
        $this->put(route('profile-builder.update', 'plans'), ['money' => 'shared', 'future_home' => ''])->assertSessionHasNoErrors();

        $this->assertSame(['shared', null], [$profile->refresh()->money, $profile->future_home]);
    }

    public function test_unknown_answers_are_refused(): void
    {
        $this->actingAs(Profile::factory()->draft()->create()->user)
            ->put(route('profile-builder.update', 'plans'), ['money' => 'lottery', 'schooling' => ['state']])
            ->assertSessionHasErrors(['money', 'schooling']);
    }

    public function test_an_approved_member_can_answer_and_take_back_without_a_new_review(): void
    {
        $profile = Profile::factory()->approved()->create(['money' => 'shared']);

        $this->actingAs($profile->user)
            ->put(route('profile-builder.update', 'plans'), ['money' => '', 'future_children' => 'yes'])
            ->assertSessionHasNoErrors();

        $this->assertSame([null, 'yes'], [$profile->refresh()->money, $profile->future_children]);
        $this->assertSame(ProfileStatus::Approved, $profile->status);
    }

    public function test_answers_that_agree_raise_the_score_and_the_super_admin_decides_how_much(): void
    {
        [$viewer, $agrees, $isOpen, $differs, $isSilent] = array_map(
            fn (?string $answer): Profile => Profile::factory()->make([
                'user_id' => 1, 'date_of_birth' => now()->subYears(28), 'city' => 'Leeds', 'marital_status' => 'never_married', 'children' => 'none',
                'education' => 'bachelors', 'religious_practice' => 'practising', 'relocate' => 'open', 'future_children' => $answer,
            ]),
            ['yes', 'yes', 'open', 'no', null],
        );
        $score = fn (Profile $other): int => app(Matchmaker::class)->score($viewer, $other);

        $this->assertSame([100, 100], [$score($agrees), $score($isSilent)]);
        $this->assertLessThan(100, $score($isOpen));
        $this->assertLessThan($score($isOpen), $score($differs));

        $settings = app(SiteSettings::class);
        $settings->match_weights = [...$settings->match_weights, 'marriage_plans' => 0];
        $this->assertSame(100, $score($differs));
    }

    public function test_the_search_puts_people_with_the_same_plans_first(): void
    {
        $same = [
            'date_of_birth' => now()->subYears(28), 'city' => 'Leeds', 'marital_status' => 'never_married', 'children' => 'none',
            'education' => 'bachelors', 'religious_practice' => 'practising', 'relocate' => 'open',
        ];
        $viewer = Profile::factory()->approved()->create([...$same, 'gender' => 'male', 'future_home' => 'own_home']);
        $agrees = Profile::factory()->approved()->create([...$same, 'gender' => 'female', 'future_home' => 'own_home']);
        $differs = Profile::factory()->approved()->create([...$same, 'gender' => 'female', 'future_home' => 'with_family']);

        $this->actingAs($viewer->user)->get(route('members.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('members.data.0.id', $agrees->id)
            ->where('members.data.1.id', $differs->id));
    }

    public function test_a_profile_shows_both_answers_side_by_side(): void
    {
        $viewer = Profile::factory()->approved()->create(['gender' => 'male', 'money' => 'shared', 'schooling' => 'state', 'family_role' => 'open']);
        $member = Profile::factory()->approved()->create(['gender' => 'female', 'money' => 'shared', 'schooling' => 'islamic', 'future_home' => 'own_home']);

        $this->actingAs($viewer->user)->get(route('members.show', $member->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('marriageAnswers', [
                ['question' => 'Home after the wedding', 'theirs' => 'In our own home', 'yours' => null, 'percent' => null],
                ['question' => 'School for children', 'theirs' => 'Islamic school', 'yours' => 'State school', 'percent' => 0],
                ['question' => 'Money', 'theirs' => 'One shared budget', 'yours' => 'One shared budget', 'percent' => 100],
            ])
            ->where('reasons', fn ($reasons): bool => collect($reasons)->firstWhere('factor', 'marriage_plans')['answer'] === '1 of 2 answers fit')
            ->missing('answers.Money'));
    }

    public function test_the_chat_offers_the_questions_and_starts_with_the_open_ones(): void
    {
        $viewer = Profile::factory()->approved()->create(['gender' => 'male', 'marriage_timing' => 'one_year']);
        $partner = Profile::factory()->approved()->create(['gender' => 'female', 'marriage_timing' => 'one_year']);
        $viewer->user->befriend($partner->user);
        $partner->user->acceptFriendRequest($viewer->user);

        $this->actingAs($viewer->user)->get(route('messages.show', $partner->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('questionsToAsk', 8)
            ->where('questionsToAsk.0', 'Where would you like to live after the wedding?')
            ->where('questionsToAsk.7', 'When would you like to marry?'));
    }
}
