<?php

namespace Tests\Feature;

use App\Enums\PhotoStatus;
use App\Enums\ProfileStatus;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MemberSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_find_only_approved_people_of_the_other_gender(): void
    {
        $match = $this->bride();
        Profile::factory()->create(['gender' => 'female']);
        Profile::factory()->approved()->create(['gender' => 'male']);

        $this->actingAsGroom();
        $this->assertFinds([$match]);
    }

    public function test_search_stays_closed_until_the_own_profile_is_approved(): void
    {
        $bride = $this->bride();

        foreach ([ProfileStatus::Draft, ProfileStatus::Pending, ProfileStatus::Rejected] as $status) {
            $this->actingAs(Profile::factory()->create(['gender' => 'male', 'status' => $status])->user);

            $this->get(route('members.index'))->assertRedirect(route('dashboard'));
            $this->get(route('members.show', $bride))->assertNotFound();
        }

        $this->actingAs(User::factory()->create()->assignRole('admin'))->get(route('members.index'))->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $fits
     * @param  array<string, mixed>  $differs
     */
    #[DataProvider('filters')]
    public function test_filters_narrow_the_search(array $filters, array $fits, array $differs): void
    {
        $match = $this->bride($fits);
        $this->bride($differs);

        $this->actingAsGroom();
        $this->assertFinds([$match], $filters);
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, mixed>, array<string, mixed>}>
     */
    public static function filters(): array
    {
        $bornYearsAgo = fn (int $years, int $days = 0): string => now()->subYears($years)->addDays($days)->toDateString();

        return [
            'youngest age, on the birthday' => [['age_from' => 30], ['date_of_birth' => $bornYearsAgo(30)], ['date_of_birth' => $bornYearsAgo(30, 1)]],
            'oldest age, until the next birthday' => [['age_to' => 30], ['date_of_birth' => $bornYearsAgo(31, 1)], ['date_of_birth' => $bornYearsAgo(31)]],
            'ages in the wrong order' => [['age_from' => 40, 'age_to' => 30], ['date_of_birth' => $bornYearsAgo(35)], ['date_of_birth' => $bornYearsAgo(45)]],
            'near a town' => [['location' => 'Leeds'], ['city' => 'Bradford'], ['city' => 'London']],
            'a typed town' => [['location' => 'Batley'], ['city' => 'Batley'], ['city' => 'Leeds']],
            'several answers' => [['marital_status' => ['divorced', 'widowed']], ['marital_status' => 'widowed'], ['marital_status' => 'never_married']],
            'practice' => [['religious_practice' => ['practising']], ['religious_practice' => 'practising'], ['religious_practice' => 'learning']],
            'children' => [['children' => ['none']], ['children' => 'none'], ['children' => 'with_me']],
            'education' => [['education' => ['masters']], ['education' => 'masters'], ['education' => 'gcse']],
            'background' => [['ethnicity' => ['turkish']], ['ethnicity' => 'turkish'], ['ethnicity' => 'arab']],
            'moving' => [['relocate' => ['abroad']], ['relocate' => 'abroad'], ['relocate' => 'no']],
        ];
    }

    public function test_unknown_filter_values_are_refused(): void
    {
        $this->actingAsGroom();

        $this->get(route('members.index', ['marital_status' => ['rich']]))->assertSessionHasErrors('marital_status.0');
        $this->get(route('members.index', ['age_from' => 12]))->assertSessionHasErrors('age_from');
    }

    public function test_best_matches_come_first_unless_the_newest_are_asked_for(): void
    {
        $same = ['date_of_birth' => now()->subYears(28), 'city' => 'Leeds', 'marital_status' => 'never_married', 'children' => 'none', 'education' => 'bachelors', 'religious_practice' => 'practising', 'relocate' => 'open'];
        $best = $this->bride($same);
        $newest = $this->bride([...$same, 'date_of_birth' => now()->subYears(50), 'city' => 'Exeter', 'children' => 'with_me']);

        $this->actingAsGroom($same);
        $this->assertFinds([$best, $newest]);
        $this->assertFinds([$newest, $best], ['sort' => 'newest']);
    }

    public function test_the_search_bar_finds_first_names_towns_and_jobs_but_never_family_names(): void
    {
        $aisha = $this->bride(['user_id' => User::factory()->create(['name' => 'Aisha Khan'])->id, 'city' => 'Leeds', 'occupation' => 'Teacher']);
        $this->bride(['user_id' => User::factory()->create(['name' => 'Hana Mirza'])->id, 'city' => 'Glasgow', 'occupation' => 'Nurse']);
        $this->actingAsGroom();

        foreach (['aish', 'leeds', 'teach'] as $keyword) {
            $this->assertFinds([$aisha], ['keyword' => $keyword]);
        }

        foreach (['Khan', 'Aisha K', 'Aisha_K', 'Aisha%K', 'Aisha%Khan'] as $keyword) {
            $this->assertFinds([], ['keyword' => $keyword]);
        }
    }

    public function test_other_members_see_a_first_name_and_no_private_answers(): void
    {
        $bride = $this->bride(['user_id' => User::factory()->create(['name' => 'Aisha Khan'])->id, 'residency' => 'student', 'maslak' => 'private']);
        $this->actingAsGroom();

        foreach ([route('members.index'), route('members.show', $bride), route('dashboard')] as $page) {
            $this->get($page)->assertOk()->assertDontSee('Khan')->assertDontSee($bride->user->email);
        }

        $this->get(route('members.show', $bride))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('member.firstName', 'Aisha')
            ->where('answers', fn ($answers): bool => ! isset($answers['Status in the UK']) && ! isset($answers['Maslak']) && isset($answers['Prayer'])));
    }

    public function test_photos_follow_the_privacy_choice_and_the_review(): void
    {
        $open = $this->bride(['photo_privacy' => 'members']);
        $private = $this->bride(['photo_privacy' => 'accepted']);
        $unreviewed = $this->bride(['photo_privacy' => 'members']);
        $this->addPhoto($open);
        $this->addPhoto($private);
        $this->addPhoto($unreviewed, PhotoStatus::Pending);
        $this->actingAsGroom();

        $this->assertStringEndsWith('/card', $this->photoOf($open)['url']);
        $this->assertStringEndsWith('/blurred', $this->photoOf($private)['url']);
        $this->assertNull($this->photoOf($private)['largeUrl']);
        $this->assertNull($this->photoOf($unreviewed));
    }

    public function test_profiles_that_are_not_approved_or_of_the_same_gender_cannot_be_opened(): void
    {
        $this->actingAsGroom();

        $this->get(route('members.show', Profile::factory()->create(['gender' => 'female'])))->assertNotFound();
        $this->get(route('members.show', Profile::factory()->approved()->create(['gender' => 'male'])))->assertNotFound();
    }

    public function test_wishes_are_saved_without_a_new_review(): void
    {
        $groom = $this->actingAsGroom();
        $this->travel(1)->hour();

        $this->put(route('match-preferences.update'), ['age_from' => 25, 'age_to' => 80, 'location' => '', 'children' => ['none']])->assertSessionHasNoErrors();

        $this->assertEquals(['age_from' => 25, 'children' => ['none']], $groom->fresh()->preferences);
        $this->assertSame(ProfileStatus::Approved, $groom->fresh()->status);
        $this->assertEquals($groom->updated_at, $groom->fresh()->updated_at);
    }

    public function test_the_number_of_queries_does_not_grow_with_the_results(): void
    {
        $this->actingAsGroom();
        $this->bride();
        $this->countQueries();
        $few = $this->countQueries();
        Profile::factory()->approved()->count(8)->create(['gender' => 'female']);

        $this->assertSame($few, $this->countQueries());
    }

    public function test_the_public_search_brings_approved_members_to_the_real_one(): void
    {
        $this->actingAsGroom();

        $this->get(route('search', ['looking_for' => 'bride', 'age_from' => 25, 'location' => 'Leeds']))
            ->assertRedirect(route('members.index', ['age_from' => 25, 'location' => 'Leeds']));
    }

    private function countQueries(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('members.index'))->assertOk();

        return count(DB::getQueryLog());
    }

    /**
     * @param  list<Profile>  $expected
     * @param  array<string, mixed>  $filters
     */
    private function assertFinds(array $expected, array $filters = []): void
    {
        $this->get(route('members.index', $filters))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Members/Index')
            ->where('members.data', fn ($members): bool => $members->pluck('id')->all() === array_column($expected, 'id')));
    }

    /**
     * @return array{url: string, largeUrl: string|null}|null
     */
    private function photoOf(Profile $profile): ?array
    {
        return $this->get(route('members.show', $profile))->viewData('page')['props']['member']['photo'];
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    private function bride(array $answers = []): Profile
    {
        return Profile::factory()->approved()->create(['gender' => 'female', ...$answers]);
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    private function actingAsGroom(array $answers = []): Profile
    {
        $groom = Profile::factory()->approved()->create(['gender' => 'male', ...$answers]);
        $this->actingAs($groom->user);

        return $groom;
    }

    private function addPhoto(Profile $profile, PhotoStatus $status = PhotoStatus::Approved): void
    {
        $profile->media()->create([
            'uuid' => fake()->uuid(), 'collection_name' => Profile::Photos, 'name' => 'Profile photo', 'file_name' => 'photo.jpg', 'disk' => 'photos',
            'size' => 1, 'manipulations' => [], 'custom_properties' => ['status' => $status->value], 'generated_conversions' => [], 'responsive_images' => [],
        ]);
    }
}
