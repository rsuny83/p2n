<?php

namespace Tests\Feature\Admin;

use App\Models\Profile;
use App\Models\User;
use App\Settings\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_super_admin_can_open_and_change_site_rules(): void
    {
        $rules = $this->rules(['require_email_verification' => false, 'maximum_photos' => 3]);

        foreach (['member', 'admin'] as $role) {
            $this->actingAs(User::factory()->create()->assignRole($role));

            $this->get(route('admin.site-settings.edit'))->assertForbidden();
            $this->put(route('admin.site-settings.update'), $rules)->assertForbidden();
        }

        $this->actingAs(User::factory()->create()->assignRole('super-admin'));
        $this->get(route('admin.site-settings.edit'))->assertOk();
        $this->put(route('admin.site-settings.update'), $rules)->assertSessionHasNoErrors();

        $this->assertSame(3, app(SiteSettings::class)->refresh()->maximum_photos);
    }

    public function test_match_weights_must_be_complete_and_count_something(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('super-admin'));
        $nothing = array_fill_keys(array_keys(config('profile.match_factors')), 0);

        foreach ([$nothing, ['age' => 5], [...$nothing, 'age' => 11], [...$nothing, 'age' => 5, 'income' => 5]] as $weights) {
            $this->put(route('admin.site-settings.update'), $this->rules(['match_weights' => $weights]))->assertSessionHasErrors();
        }

        $this->put(route('admin.site-settings.update'), $this->rules(['match_weights' => [...$nothing, 'age' => '5']]))->assertSessionHasNoErrors();
        $this->assertSame(5, app(SiteSettings::class)->refresh()->match_weights['age']);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function rules(array $changes): array
    {
        return [...app(SiteSettings::class)->toArray(), ...$changes];
    }

    public function test_unconfirmed_members_reach_the_dashboard_only_when_the_rule_is_off(): void
    {
        $this->actingAs(Profile::factory()->draft()->for(User::factory()->unverified())->create()->user);

        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));

        app(SiteSettings::class)->fill(['require_email_verification' => false])->save();

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('verification.notice'))->assertOk();
    }
}
