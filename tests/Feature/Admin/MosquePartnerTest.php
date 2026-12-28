<?php

namespace Tests\Feature\Admin;

use App\Models\MosquePartner;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class MosquePartnerTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_team_can_manage_mosques(): void
    {
        $mosque = MosquePartner::factory()->create();
        $this->actingAs(Profile::factory()->approved()->create()->user->assignRole('member'));

        $this->get(route('admin.mosques.index'))->assertForbidden();
        $this->post(route('admin.mosques.store'), $this->answers())->assertForbidden();
        $this->put(route('admin.mosques.update', $mosque), $this->answers())->assertForbidden();
        $this->delete(route('admin.mosques.destroy', $mosque))->assertForbidden();
        $this->get(route('admin.mosques.poster', $mosque))->assertForbidden();
        $this->get(route('admin.mosques.qr-code', [$mosque, 'svg']))->assertForbidden();

        $this->assertModelExists($mosque);
    }

    public function test_an_admin_adds_a_mosque_and_it_gets_its_own_link(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.mosques.store'), $this->answers())->assertRedirect(route('admin.mosques.index'));
        $this->post(route('admin.mosques.store'), $this->answers(['city' => 'Leeds']));
        $this->post(route('admin.mosques.store'), $this->answers(['name' => '☪']));

        $this->post(route('admin.mosques.store'), $this->answers(['name' => 'Central Jamia Mosque and Islamic Education Centre']));

        $this->assertSame(['masjid-an-noor', 'masjid-an-noor-2', 'mosque', 'central-jamia-mosque-and-islamic'], MosquePartner::orderBy('id')->pluck('code')->all());
    }

    public function test_a_mosque_needs_a_name_a_city_and_a_real_email(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.mosques.store'), ['contact_email' => 'nobody', 'is_active' => true])
            ->assertSessionHasErrors(['name', 'city', 'contact_email']);

        $this->assertDatabaseEmpty('mosque_partners');
    }

    public function test_changing_the_name_keeps_the_printed_link(): void
    {
        $mosque = MosquePartner::factory()->create(['name' => 'Old Name']);
        $this->actingAsAdmin();

        $this->put(route('admin.mosques.update', $mosque), $this->answers(['is_active' => false, 'code' => 'other']))->assertSessionHasNoErrors();

        $mosque->refresh();
        $this->assertSame(['Masjid An-Noor', 'old-name', false], [$mosque->name, $mosque->code, $mosque->is_active]);
    }

    public function test_a_member_who_uses_the_link_is_counted_for_the_mosque(): void
    {
        $mosque = MosquePartner::factory()->create();

        $this->get(route('join', $mosque->code))->assertRedirect(route('register'));
        $this->get(route('register'))->assertInertia(fn (AssertableInertia $page) => $page->where('invitedBy', $mosque->name));
        $this->register()->assertSessionHasNoErrors()->assertSessionMissing(MosquePartner::SessionKey);

        $this->assertTrue(User::firstWhere('email', 'new@example.com')->mosquePartner->is($mosque));

        Profile::factory()->approved()->for(User::factory()->for($mosque))->create();
        $this->actingAsAdmin();
        $this->get(route('admin.mosques.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('mosques.data.0.joined', 2)
            ->where('mosques.data.0.approved', 1)
            ->where('totals', ['active' => 1, 'joined' => 2]));
    }

    public function test_an_unknown_or_switched_off_link_still_leads_to_the_sign_up_page(): void
    {
        foreach (['no-such-mosque', MosquePartner::factory()->switchedOff()->create()->code] as $code) {
            $this->get(route('join', $code))->assertRedirect(route('register'))->assertSessionMissing(MosquePartner::SessionKey);
        }

        $this->register()->assertSessionHasNoErrors();
        $this->assertNull(User::firstWhere('email', 'new@example.com')->mosque_partner_id);
    }

    public function test_a_link_switched_off_before_registering_does_not_count(): void
    {
        $mosque = MosquePartner::factory()->create();
        $this->get(route('join', $mosque->code));
        $mosque->update(['is_active' => false]);

        $this->register()->assertSessionHasNoErrors();

        $this->assertNull(User::firstWhere('email', 'new@example.com')->mosque_partner_id);
    }

    public function test_a_visitor_cannot_choose_the_mosque_in_the_form(): void
    {
        $this->register(['mosque_partner_id' => MosquePartner::factory()->create()->id]);

        $this->assertNull(User::firstWhere('email', 'new@example.com')->mosque_partner_id);
    }

    public function test_the_members_of_a_deleted_mosque_stay(): void
    {
        $mosque = MosquePartner::factory()->create();
        $profile = Profile::factory()->approved()->for(User::factory()->for($mosque))->create();
        $this->actingAsAdmin();

        $this->delete(route('admin.mosques.destroy', $mosque))->assertRedirect(route('admin.mosques.index'));

        $this->assertModelMissing($mosque);
        $this->assertModelExists($profile);
        $this->assertNull($profile->user->fresh()->mosque_partner_id);
    }

    public function test_the_team_gets_a_poster_and_qr_codes(): void
    {
        $mosque = MosquePartner::factory()->create(['name' => 'Masjid <b>An-Noor</b>']);
        $this->actingAsAdmin();

        $this->get(route('admin.mosques.poster', $mosque))->assertOk()->assertSee('Masjid <b>An-Noor</b> invites you');
        $this->get(route('admin.mosques.qr-code', [$mosque, 'svg']))->assertOk()->assertHeader('Content-Type', 'image/svg+xml')->assertSee('<svg', false);

        $png = $this->get(route('admin.mosques.qr-code', [$mosque, 'png']))->assertOk()->assertDownload("qr-{$mosque->code}.png");
        $this->assertSame('image/png', getimagesizefromstring($png->getContent())['mime']);
    }

    public function test_the_review_page_shows_who_introduced_a_member(): void
    {
        $mosque = MosquePartner::factory()->create();
        $profile = Profile::factory()->approved()->for(User::factory()->for($mosque))->create();
        $this->actingAsAdmin();

        $this->get(route('admin.reviews.show', $profile))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('profile.joinedThrough', $mosque->name));
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('admin'));
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function answers(array $changes = []): array
    {
        return [...['name' => 'Masjid An-Noor', 'city' => 'Blackburn', 'contact_name' => '', 'contact_email' => '', 'is_active' => true], ...$changes];
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function register(array $extra = []): TestResponse
    {
        return $this->post(route('register'), [
            'gender' => 'female',
            'date_of_birth' => now()->subYears(27)->toDateString(),
            'city' => 'Blackburn',
            'name' => 'New Member',
            'email' => 'new@example.com',
            'password' => 'a-long-Passw0rd!',
            'password_confirmation' => 'a-long-Passw0rd!',
            'consent' => true,
            ...$extra,
        ]);
    }
}
