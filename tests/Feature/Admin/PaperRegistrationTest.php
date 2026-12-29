<?php

namespace Tests\Feature\Admin;

use App\Enums\ProfileStatus;
use App\Http\Controllers\Auth\WelcomeController;
use App\Models\MosquePartner;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\PaperRegistrationEntered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class PaperRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_members_cannot_register_others(): void
    {
        $this->actingAs(Profile::factory()->approved()->create()->user->assignRole('member'));

        $this->get(route('admin.registration-form'))->assertForbidden();
        $this->get(route('admin.paper-registrations.create'))->assertForbidden();
        $this->post(route('admin.paper-registrations.store'), $this->answers())->assertForbidden();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_the_printed_form_has_every_question_of_the_website(): void
    {
        $this->actingAsAdmin();
        $mosque = MosquePartner::factory()->create(['name' => 'Masjid <b>An-Noor</b>']);

        $page = $this->get(route('admin.registration-form', $mosque))->assertOk()->assertSee('Masjid <b>An-Noor</b>');

        foreach (collect(config('profile.options'))->flatten() as $answer) {
            $page->assertSee($answer);
        }

        $this->get(route('admin.registration-form'))->assertOk()->assertSee('Signature');
    }

    public function test_a_complete_form_goes_to_review_and_counts_for_the_mosque(): void
    {
        $admin = $this->actingAsAdmin();
        $mosque = MosquePartner::factory()->create();

        $this->post(route('admin.paper-registrations.store'), $this->answers(['email' => ' Yusuf@Example.com ', 'mosque_partner_id' => $mosque->id]))
            ->assertSessionHasNoErrors()->assertSessionHas('status', 'Yusuf Khan is registered and waits under Reviews.');

        $user = User::firstWhere('email', 'yusuf@example.com');
        $this->assertTrue($user->hasRole('member'));
        $this->assertTrue($user->mosquePartner->is($mosque));
        $this->assertSame($admin->id, $user->registered_by);
        $this->assertSame(ProfileStatus::Pending, $user->profile->status);
        $this->assertNotNull($user->profile->consented_at);
        $this->assertAuthenticatedAs($admin);
        Notification::assertSentTo($user, PaperRegistrationEntered::class);
        $this->get(route('admin.reviews.show', $user->profile))->assertInertia(fn (AssertableInertia $page) => $page->where('profile.joinedOnPaper', true));
    }

    public function test_open_answers_can_be_given_later_but_wrong_ones_are_refused(): void
    {
        $this->actingAsAdmin();
        $only = fn (array $changes = []): array => [...array_intersect_key($this->answers(), array_flip(['name', 'email', 'gender', 'date_of_birth', 'city', 'consent'])), ...$changes];

        $this->post(route('admin.paper-registrations.store'), $only(['about_me' => '', 'prayer' => '']))->assertSessionHasNoErrors();
        $this->assertSame(ProfileStatus::Draft, User::firstWhere('email', 'yusuf@example.com')->profile->status);

        $this->post(route('admin.paper-registrations.store'), $only())->assertSessionHasErrors('email');
        $this->post(route('admin.paper-registrations.store'), $only([
            'email' => 'other@example.com', 'hijab_or_beard' => 'niqab', 'about_me' => 'Too short', 'consent' => false,
            'date_of_birth' => today()->subYears(17)->toDateString(), 'mosque_partner_id' => 999,
        ]))->assertSessionHasErrors(['hijab_or_beard', 'about_me', 'consent', 'date_of_birth', 'mosque_partner_id']);
    }

    public function test_the_link_in_the_email_sets_the_first_password_once(): void
    {
        $user = User::factory()->unverified()->has(Profile::factory())->create()->assignRole('member');
        $url = WelcomeController::urlFor($user);
        $password = ['password' => 'a-new-password-1', 'password_confirmation' => 'a-new-password-1'];

        $this->get($url)->assertInertia(fn (AssertableInertia $page) => $page->component('Auth/Welcome')->where('email', $user->email));
        $this->post($url, ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->post($url, $password)->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('a-new-password-1', $user->fresh()->password));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        Auth::logout();
        $this->get($url)->assertRedirect(route('password.request'));
        $this->post($url, $password)->assertRedirect(route('password.request'));
        $this->assertGuest();
    }

    public function test_changed_and_old_links_do_not_open_an_account(): void
    {
        [$user, $other] = User::factory(2)->create();
        $url = WelcomeController::urlFor($user);

        $this->get(str_replace("/welcome/{$user->id}?", "/welcome/{$other->id}?", $url))->assertRedirect(route('password.request'));
        $this->get(route('welcome', $user))->assertRedirect(route('password.request'));

        $this->travel(WelcomeController::DaysOpen + 1)->days();
        $this->get($url)->assertRedirect(route('password.request'));
    }

    public function test_the_email_names_the_mosque_and_has_the_link(): void
    {
        $user = User::factory()->for(MosquePartner::factory()->create(['name' => 'Masjid An-Noor']))->create();

        $mail = (new PaperRegistrationEntered)->toMail($user);

        $this->assertStringContainsString('Masjid An-Noor', $mail->introLines[0]);
        $this->assertStringContainsString("/welcome/{$user->id}?", $mail->actionUrl);
    }

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->create()->assignRole('admin');
        $this->actingAs($admin);

        return $admin;
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function answers(array $changes = []): array
    {
        return [
            'name' => 'Yusuf Khan', 'email' => 'yusuf@example.com', 'gender' => 'male', 'date_of_birth' => '1996-04-12', 'city' => 'Newcastle upon Tyne',
            'marital_status' => 'never_married', 'children' => 'none', 'ethnicity' => 'pakistani', 'height_cm' => array_key_first(Profile::heightOptions()),
            'education' => 'bachelors', 'occupation' => 'Teacher', 'residency' => 'citizen', 'religious_practice' => 'practising', 'prayer' => 'five_daily',
            'maslak' => '', 'hijab_or_beard' => 'full_beard', 'smoking' => 'no', 'relocate' => 'within_uk', 'photo_privacy' => 'accepted',
            'about_me' => str_repeat('I teach and I like walking. ', 3), 'looking_for' => str_repeat('Somebody kind and patient. ', 3), 'consent' => true,
            ...$changes,
        ];
    }
}
