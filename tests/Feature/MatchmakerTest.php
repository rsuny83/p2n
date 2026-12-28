<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Services\Matchmaker;
use App\Settings\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchmakerTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_people_who_share_everything_fit_completely(): void
    {
        $this->assertSame(100, $this->score($this->person(), $this->person()));
    }

    public function test_every_difference_lowers_the_score(): void
    {
        $changes = [
            'date_of_birth' => now()->subYears(45), 'city' => 'Glasgow', 'marital_status' => 'divorced',
            'education' => 'doctorate', 'religious_practice' => 'learning', 'children' => 'with_me',
        ];

        foreach ($changes as $answer => $value) {
            $this->assertLessThan(100, $this->score($this->person(), $this->person([$answer => $value])), $answer);
        }
    }

    public function test_the_score_counts_the_wishes_of_both_people_and_is_the_same_for_both(): void
    {
        $viewer = $this->person();
        $other = $this->person(['preferences' => ['marital_status' => ['widowed']]]);

        $this->assertLessThan(100, $this->score($viewer, $other));
        $this->assertSame($this->score($viewer, $other), $this->score($other, $viewer));
        $this->assertSame(1.0, $this->matchmaker()->fit($viewer, $other));
    }

    public function test_a_wish_replaces_the_comparison_of_the_two_profiles(): void
    {
        $viewer = $this->person(['preferences' => ['age_from' => 38, 'age_to' => 42, 'location' => 'Glasgow']]);
        $reasons = array_column($this->matchmaker()->reasons($viewer, $this->person(['date_of_birth' => now()->subYears(40), 'city' => 'Edinburgh'])), 'percent', 'factor');

        $this->assertSame(100, $reasons['age']);
        $this->assertSame(80, $reasons['location']);
    }

    public function test_ethnic_background_counts_only_for_someone_who_asks_for_it(): void
    {
        $other = $this->person(['ethnicity' => 'turkish']);

        $this->assertSame(100, $this->score($this->person(['ethnicity' => 'somali']), $other));
        $this->assertLessThan(100, $this->score($this->person(['preferences' => ['ethnicity' => ['somali']]]), $other));
    }

    public function test_weights_decide_what_counts(): void
    {
        $other = $this->person(['religious_practice' => 'learning']);
        $this->assertLessThan(100, $this->score($this->person(), $other));

        $settings = app(SiteSettings::class);
        $settings->match_weights = [...$settings->match_weights, 'religious_practice' => 0];

        $this->assertSame(100, $this->score($this->person(), $other));
        $this->assertNotContains('religious_practice', array_column($this->matchmaker()->reasons($this->person(), $other), 'factor'));
    }

    public function test_every_offered_town_belongs_to_one_region(): void
    {
        $this->assertEqualsCanonicalizing(config('profile.cities'), array_merge(...array_values(config('profile.regions'))));
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    private function person(array $answers = []): Profile
    {
        return Profile::factory()->make([
            'user_id' => 1, 'date_of_birth' => now()->subYears(28), 'city' => 'Leeds', 'marital_status' => 'never_married', 'children' => 'none',
            'education' => 'bachelors', 'religious_practice' => 'practising', 'relocate' => 'no', ...$answers,
        ]);
    }

    private function score(Profile $viewer, Profile $other): int
    {
        return $this->matchmaker()->score($viewer, $other);
    }

    private function matchmaker(): Matchmaker
    {
        return app(Matchmaker::class);
    }
}
