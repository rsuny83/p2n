<?php

namespace Tests\Feature\Admin;

use App\Models\DiscountCode;
use App\Models\MosquePartner;
use App\Models\Subscription;
use App\Models\User;
use App\Settings\MembershipSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\FakeStripe;
use Tests\TestCase;

class MembershipSettingsTest extends TestCase
{
    use RefreshDatabase;

    private FakeStripe $stripe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stripe = FakeStripe::start();
    }

    public function test_only_the_super_admin_sees_prices_and_keys(): void
    {
        foreach (['member', 'admin'] as $role) {
            $this->actingAs(User::factory()->create()->assignRole($role));
            $this->get(route('admin.membership-settings.edit'))->assertForbidden();
            $this->put(route('admin.membership-settings.update'), $this->settings())->assertForbidden();
        }
    }

    public function test_prices_are_saved_in_pence_and_keys_encrypted_and_hidden(): void
    {
        $this->actingAsSuperAdmin();

        $this->put(route('admin.membership-settings.update'), $this->settings(['is_required' => true, 'monthly_price' => '8.29', 'stripe_secret' => 'sk_test_abc', 'stripe_webhook_secret' => 'whsec_abc']))
            ->assertSessionHasNoErrors();

        $settings = app(MembershipSettings::class)->refresh();
        $this->assertSame([829, 'sk_test_abc', true], [$settings->monthly_price, $settings->stripe_secret, $settings->is_required]);
        $this->assertStringNotContainsString('sk_test_abc', (string) DB::table('settings')->where('name', 'stripe_secret')->value('payload'));
        $this->get(route('admin.membership-settings.edit'))->assertDontSee('sk_test_abc')->assertDontSee('whsec_abc')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('hasSecret', true)->where('isTest', true)->where('settings.monthly_price', '8.29'));

        $this->put(route('admin.membership-settings.update'), $this->settings(['is_required' => true]))->assertSessionHasNoErrors();
        $this->assertSame('sk_test_abc', app(MembershipSettings::class)->refresh()->stripe_secret);
    }

    public function test_payments_cannot_open_without_keys_or_with_a_wrong_key(): void
    {
        $this->actingAsSuperAdmin();

        $this->put(route('admin.membership-settings.update'), $this->settings(['is_required' => true]))->assertSessionHasErrors(['stripe_secret', 'stripe_webhook_secret']);
        $this->put(route('admin.membership-settings.update'), $this->settings(['stripe_secret' => 'pk_test_abc']))->assertSessionHasErrors('stripe_secret');

        $this->stripe->answers['get balance'] = ['error' => ['type' => 'invalid_request_error', 'message' => 'Invalid API Key provided']];
        $this->put(route('admin.membership-settings.update'), $this->settings(['stripe_secret' => 'sk_test_abc']))->assertSessionHasErrors('stripe_secret');

        $this->assertNull(app(MembershipSettings::class)->refresh()->stripe_secret);
    }

    public function test_going_live_removes_test_memberships_and_there_is_no_way_back_with_paying_members(): void
    {
        $this->actingAsSuperAdmin();
        app(MembershipSettings::class)->fill(['stripe_secret' => 'sk_test_abc'])->save();
        $member = $this->payingMember();

        $this->put(route('admin.membership-settings.update'), $this->settings(['stripe_secret' => 'sk_live_abc']))->assertSessionHasNoErrors();
        $this->assertDatabaseEmpty('subscriptions');
        $this->assertNull($member->fresh()->stripe_id);

        $this->payingMember();
        $this->put(route('admin.membership-settings.update'), $this->settings(['stripe_secret' => 'sk_test_abc']))->assertSessionHasErrors('stripe_secret');
        $this->assertDatabaseCount('subscriptions', 1);
    }

    public function test_an_admin_manages_discount_codes(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('member'))->post(route('admin.discount-codes.store'), $this->code())->assertForbidden();
        $this->actingAs(User::factory()->create()->assignRole('admin'));

        $this->post(route('admin.discount-codes.store'), $this->code(['code' => ' ramadan25 ']))->assertSessionHasNoErrors();
        $this->post(route('admin.discount-codes.store'), $this->code(['code' => 'Ramadan25']))->assertSessionHasErrors('code');
        $this->post(route('admin.discount-codes.store'), $this->code(['code' => 'A B', 'percent' => 100]))->assertSessionHasErrors(['code', 'percent']);

        $code = DiscountCode::sole();
        $this->assertSame('RAMADAN25', $code->code);
        $this->put(route('admin.discount-codes.update', $code), $this->code(['code' => 'RAMADAN25', 'is_active' => false]))->assertSessionHasNoErrors();
        $this->get(route('admin.memberships.index'))->assertInertia(fn (AssertableInertia $page) => $page->where('codes.0.problem', 'Switched off'));

        $this->delete(route('admin.discount-codes.destroy', $code));
        $this->assertModelMissing($code);
    }

    public function test_the_team_sees_who_pays_and_through_which_mosque(): void
    {
        $mosque = MosquePartner::factory()->create();
        $this->payingMember()->mosquePartner()->associate($mosque)->save();
        $this->payingMember(['plan' => 'yearly', 'stripe_status' => 'past_due']);
        User::factory()->for($mosque)->create();
        $this->actingAs(User::factory()->create()->assignRole('admin'));

        $this->get(route('admin.memberships.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('figures.active', 1)->where('figures.plans.0.count', 1)->where('figures.failed', 1)
            ->where('memberships.data.0.state', 'failed')
            ->where('memberships.data.1.through', $mosque->name));
        $this->get(route('admin.mosques.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('mosques.data.0.joined', 2)->where('mosques.data.0.paid', 1));
    }

    private function actingAsSuperAdmin(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('super-admin'));
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function payingMember(array $details = []): User
    {
        $user = User::factory()->create();
        $user->forceFill(['stripe_id' => "cus_{$user->id}"])->save();
        Subscription::create(['user_id' => $user->id, 'type' => 'default', 'stripe_id' => "sub_{$user->id}", 'stripe_status' => 'active', 'plan' => 'monthly', 'amount' => 799, ...$details]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function settings(array $changes = []): array
    {
        return [
            'is_required' => false, 'monthly_price' => '7.99', 'half_yearly_price' => '39.99', 'yearly_price' => '59.99',
            'mosque_discount' => 20, 'free_matches' => 2, 'stripe_secret' => '', 'stripe_webhook_secret' => '', ...$changes,
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function code(array $changes = []): array
    {
        return ['code' => 'WELCOME', 'percent' => 25, 'is_active' => true, 'last_day' => null, 'maximum_uses' => null, ...$changes];
    }
}
