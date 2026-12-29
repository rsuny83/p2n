<?php

namespace Tests\Feature\Admin;

use App\Models\DiscountCode;
use App\Models\MosquePartner;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Memberships;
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

        $this->put(route('admin.membership-settings.update'), $this->settings(['is_required' => true, 'monthly_price' => '8.29', 'test_secret' => 'sk_test_abc']))
            ->assertSessionHasNoErrors();

        $settings = app(MembershipSettings::class)->refresh();
        $this->assertSame([829, 'sk_test_abc', true, true], [$settings->monthly_price, $settings->test_secret, $settings->is_required, $settings->isTest()]);
        $this->assertStringNotContainsString('sk_test_abc', (string) DB::table('settings')->where('name', 'test_secret')->value('payload'));
        $this->get(route('admin.membership-settings.edit'))->assertDontSee('sk_test_abc')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('saved.test_secret', true)->where('saved.live_secret', false)->where('settings.monthly_price', '8.29'));

        $this->put(route('admin.membership-settings.update'), $this->settings(['is_required' => true]))->assertSessionHasNoErrors();
        $this->assertSame('sk_test_abc', app(MembershipSettings::class)->refresh()->test_secret);
    }

    public function test_the_packages_are_worded_hidden_and_highlighted_by_the_super_admin(): void
    {
        $this->actingAsSuperAdmin();
        $plans = $this->settings()['plans'];
        $plans['monthly'] = [...$plans['monthly'], 'name' => 'Barakah', 'badge' => 'New', 'features' => "Every filter\r\n\r\n  All matches "];
        $plans['yearly']['is_shown'] = false;

        $this->put(route('admin.membership-settings.update'), $this->settings(['plans' => $plans, 'highlighted_plan' => 'monthly', 'page_title' => 'Our packages', 'monthly_price' => '9.50']))->assertSessionHasNoErrors();

        $offers = app(Memberships::class)->offers();
        $this->assertSame(['monthly', 'half_yearly'], array_column($offers, 'plan'));
        $this->assertSame(['Barakah', '£9.50', 'New', '', true], [$offers[0]['label'], $offers[0]['price'], $offers[0]['badge'], $offers[0]['tagline'], $offers[0]['isBest']]);
        $this->assertSame(['Every filter', 'All matches'], $offers[0]['features']);
        $this->get(route('pricing'))->assertSeeInOrder(['Our packages', 'Barakah', '£9.50', 'All matches'])->assertDontSee('£59.99');
        $this->get(route('admin.membership-settings.edit'))->assertInertia(fn (AssertableInertia $page) => $page->where('settings.plans.monthly.features', "Every filter\nAll matches"));
    }

    public function test_packages_need_a_name_short_lists_and_at_least_one_on_the_page(): void
    {
        $this->actingAsSuperAdmin();
        $save = fn (array $change) => $this->put(route('admin.membership-settings.update'), $this->settings(['plans' => array_map(fn (array $plan): array => [...$plan, ...$change], $this->settings()['plans'])]));

        $save(['name' => ''])->assertSessionHasErrors('plans.monthly.name');
        $save(['features' => str_repeat("One more\n", 9)])->assertSessionHasErrors('plans.monthly.features');
        $save(['is_shown' => false])->assertSessionHasErrors('plans');
        $this->put(route('admin.membership-settings.update'), $this->settings(['plans' => ['monthly' => 'x']]))->assertSessionHasErrors('plans');
    }

    public function test_payments_cannot_open_without_the_keys_of_the_chosen_mode(): void
    {
        $this->actingAsSuperAdmin();
        $save = fn (array $changes) => $this->put(route('admin.membership-settings.update'), $this->settings($changes));

        $save(['is_required' => true])->assertSessionHasErrors('test_secret');
        $save(['is_required' => true, 'stripe_mode' => 'live', 'test_secret' => 'sk_test_abc'])->assertSessionHasErrors(['live_secret', 'live_webhook_secret']);
        $save(['test_secret' => 'sk_live_abc', 'live_secret' => 'sk_test_abc'])->assertSessionHasErrors(['test_secret', 'live_secret']);

        $this->stripe->answers['get balance'] = ['error' => ['type' => 'invalid_request_error', 'message' => 'Invalid API Key provided']];
        $save(['test_secret' => 'sk_test_abc'])->assertSessionHasErrors('test_secret');

        $this->assertNull(app(MembershipSettings::class)->refresh()->test_secret);
    }

    public function test_going_live_removes_test_memberships_and_there_is_no_way_back_with_paying_members(): void
    {
        $this->actingAsSuperAdmin();
        app(MembershipSettings::class)->fill(['test_secret' => 'sk_test_abc'])->save();
        $member = $this->payingMember();
        $live = ['stripe_mode' => 'live', 'live_secret' => 'sk_live_abc', 'live_webhook_secret' => 'whsec_live'];

        $this->put(route('admin.membership-settings.update'), $this->settings(['live_secret' => 'sk_live_abc']))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('subscriptions', 1);

        $this->put(route('admin.membership-settings.update'), $this->settings($live))->assertSessionHasNoErrors();
        $this->assertDatabaseEmpty('subscriptions');
        $this->assertNull($member->fresh()->stripe_id);
        app(MembershipSettings::class)->apply();
        $this->assertSame(['sk_live_abc', 'whsec_live'], [config('cashier.secret'), config('cashier.webhook.secret')]);

        $this->payingMember();
        $this->put(route('admin.membership-settings.update'), $this->settings())->assertSessionHasErrors('stripe_mode');
        $this->assertFalse(app(MembershipSettings::class)->refresh()->isTest());
        $this->assertDatabaseCount('subscriptions', 1);
    }

    public function test_a_test_payment_uses_the_test_key_even_in_live_mode_and_leaves_no_membership(): void
    {
        $this->actingAsSuperAdmin();
        $this->post(route('admin.test-payment.store'))->assertSessionHasErrors('test_payment');
        app(MembershipSettings::class)->fill(['stripe_mode' => 'live', 'test_secret' => 'sk_test_abc', 'live_secret' => 'sk_live_abc'])->save();

        $this->post(route('admin.test-payment.store'))->assertRedirect('https://checkout.stripe.com/pay');
        $this->assertSame('sk_test_abc', config('cashier.secret'));
        $this->assertSame([['coupon' => 'first-payment-20-off']], $this->stripe->sentTo('post', 'checkout/sessions')['discounts']);

        $session = ['id' => 'cs_test', 'object' => 'checkout.session', 'metadata' => ['purpose' => 'test-payment'], 'subscription' => 'sub_try', 'amount_total' => 639];
        $this->stripe->answers['get checkout/sessions/cs_test'] = [...$session, 'payment_status' => 'unpaid'];
        $this->get(route('admin.test-payment.show', 'cs_test'))->assertSessionHasErrors('test_payment');
        $this->assertNull($this->stripe->sentTo('delete', 'subscriptions/sub_try'));

        $this->stripe->answers['get checkout/sessions/cs_test'] = [...$session, 'payment_status' => 'paid'];
        $this->get(route('admin.test-payment.show', 'cs_test'))->assertRedirect(route('admin.membership-settings.edit'));
        $this->assertStringContainsString('£6.39', session('status'));
        $this->assertNotNull($this->stripe->sentTo('delete', 'subscriptions/sub_try'));
        $this->assertDatabaseEmpty('subscriptions');

        $this->actingAs(User::factory()->create()->assignRole('admin'))->post(route('admin.test-payment.store'))->assertForbidden();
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
            'mosque_discount' => 20, 'free_matches' => 2, 'stripe_mode' => 'test',
            'highlighted_plan' => 'yearly', 'page_title' => 'One membership', 'page_intro' => null, 'page_note' => null, 'guest_button' => 'Join', 'free_features' => 'Your profile', 'full_features' => 'Write first',
            'plans' => array_fill_keys(['monthly', 'half_yearly', 'yearly'], ['name' => 'Full', 'tagline' => null, 'badge' => null, 'features' => 'Write first', 'is_shown' => true]),
            ...$changes,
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
