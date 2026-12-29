<?php

namespace Tests\Feature\Admin;

use App\Enums\LeafletFormat;
use App\Models\MosquePartner;
use App\Models\Profile;
use App\Models\User;
use App\Settings\LeafletSettings;
use App\Settings\MembershipSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class LeafletTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_team_opens_leaflets_and_only_the_super_admin_changes_them(): void
    {
        $this->actingAs(Profile::factory()->approved()->create()->user->assignRole('member'));
        $this->get(route('admin.leaflets.index'))->assertForbidden();
        $this->get(route('admin.leaflets.show', 'a5'))->assertForbidden();

        $this->actingAs(User::factory()->create()->assignRole('admin'));
        $this->get(route('admin.leaflets.index'))->assertInertia(fn (AssertableInertia $page) => $page->where('settings', null)->has('formats', 4));
        $this->put(route('admin.leaflets.update'), $this->answers())->assertForbidden();
    }

    public function test_every_format_opens_with_and_without_a_mosque(): void
    {
        $mosque = MosquePartner::factory()->create(['name' => 'Masjid <b>An-Noor</b>', 'city' => 'Newcastle']);
        $this->actingAs(User::factory()->create()->assignRole('admin'));

        foreach (LeafletFormat::cases() as $format) {
            $this->get(route('admin.leaflets.show', $format))->assertOk()
                ->assertSee('www.path2nikah.co.uk')->assertSee('<svg', false)->assertDontSee('% off your first membership');

            $this->get(route('admin.leaflets.show', [$format, $mosque]))->assertOk()
                ->assertSee('Together with Masjid <b>An-Noor</b>, Newcastle')->assertSee("/join/{$mosque->code}")->assertSee('20% off your first membership');
        }

        $this->get('/admin/leaflets/billboard')->assertNotFound();
    }

    public function test_a_leaflet_promises_no_discount_when_there_is_none(): void
    {
        app(MembershipSettings::class)->fill(['mosque_discount' => 0])->save();
        $this->actingAs(User::factory()->create()->assignRole('admin'));

        $this->get(route('admin.leaflets.show', ['a5', MosquePartner::factory()->create()]))->assertDontSee('off your first membership');
    }

    public function test_the_super_admin_changes_wording_and_colours(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('super-admin'));

        $this->put(route('admin.leaflets.update'), $this->answers(['points' => ['First line', '', 'Second line'], 'for_parents' => '', 'color_primary' => '#23415a']))
            ->assertSessionHasNoErrors();

        $this->assertSame(['First line', 'Second line'], app(LeafletSettings::class)->refresh()->points);
        $this->get(route('admin.leaflets.show', 'a5'))->assertSee('--color-primary:#23415a', false)->assertSee('Second line')->assertDontSee('For parents too');
    }

    public function test_unreadable_colours_and_wrong_addresses_are_refused(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('super-admin'));

        $this->put(route('admin.leaflets.update'), $this->answers(['color_primary' => '#f5efe0', 'color_accent' => 'red;}', 'web_address' => 'https://example.com/x', 'points' => ['']]))
            ->assertSessionHasErrors(['color_primary', 'color_accent', 'web_address', 'points']);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function answers(array $changes = []): array
    {
        return [...app(LeafletSettings::class)->toArray(), ...$changes];
    }
}
