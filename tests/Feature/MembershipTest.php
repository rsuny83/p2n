<?php

namespace Tests\Feature;

use App\Models\DiscountCode;
use App\Models\MatchSuggestion;
use App\Models\MosquePartner;
use App\Models\Profile;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\MembershipNews;
use App\Notifications\TeamAlert;
use App\Settings\MembershipSettings;
use App\Settings\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FakeStripe;
use Tests\TestCase;

class MembershipTest extends TestCase
{
    use RefreshDatabase;

    private FakeStripe $stripe;

    private Profile $groom;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutDefer();
        $this->stripe = FakeStripe::start();
        app(MembershipSettings::class)->fill(['is_required' => true, 'test_secret' => 'sk_test_1', 'test_webhook_secret' => 'whsec_test'])->save();
        app(SiteSettings::class)->fill(['minimum_match_score' => 0])->save();
        $this->groom = Profile::factory()->approved()->create(['gender' => 'male']);
    }

    public function test_a_member_is_sent_to_stripe_with_the_right_price(): void
    {
        $this->actingAs($this->groom->user)->choose('half_yearly')->assertRedirect('https://checkout.stripe.com/pay');

        $price = $this->stripe->sentTo('post', 'prices');
        $this->assertSame([3999, 'gbp', 6], [$price['unit_amount'], $price['currency'], $price['recurring']['interval_count']]);

        $checkout = $this->stripe->sentTo('post', 'checkout/sessions');
        $this->assertSame('subscription', $checkout['mode']);
        $this->assertSame('half_yearly', $checkout['subscription_data']['metadata']['plan']);
        $this->assertStringEndsWith('?paid={CHECKOUT_SESSION_ID}', $checkout['success_url']);
        $this->assertStringContainsString('renews at £39.99 every 6 months', $checkout['custom_text']['submit']['message']);
        $this->assertArrayNotHasKey('discounts', $checkout);
    }

    public function test_members_from_a_mosque_pay_less_the_first_time_only(): void
    {
        $this->groom->user->mosquePartner()->associate(MosquePartner::factory()->create())->save();

        $this->actingAs($this->groom->user)->get(route('membership.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('discount.percent', 20)
            ->where('offers.0.firstPrice', '£6.39')->where('offers.0.price', '£7.99')
            ->where('offers.1.firstPrice', '£31.99')
            ->where('offers.2.firstPrice', '£47.99'));

        $this->choose('monthly');
        $this->assertSame('once', $this->stripe->sentTo('post', 'coupons')['duration']);
        $this->assertSame([['coupon' => 'first-payment-20-off']], $this->stripe->sentTo('post', 'checkout/sessions')['discounts']);

        $this->subscribe($this->groom->user, ['stripe_status' => 'canceled', 'ends_at' => now()->subDay()]);
        $this->get(route('membership.show'))->assertInertia(fn (AssertableInertia $page) => $page->where('discount', null)->where('offers.0.firstPrice', '£7.99'));
        $this->choose('monthly');
        $this->assertArrayNotHasKey('discounts', $this->stripe->sentTo('post', 'checkout/sessions'));
    }

    public function test_the_higher_of_mosque_discount_and_code_counts(): void
    {
        $this->groom->user->mosquePartner()->associate(MosquePartner::factory()->create())->save();
        DiscountCode::factory()->create(['code' => 'SMALL', 'percent' => 10]);
        $big = DiscountCode::factory()->create(['code' => 'EID30', 'percent' => 30]);
        $this->actingAs($this->groom->user);

        $this->get(route('membership.show', ['code' => 'small']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('discount.percent', 20)->where('code.problem', 'You already have an equal or better discount.'));
        $this->get(route('membership.show', ['code' => ' eid30 ']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('discount.percent', 30)->where('code.problem', null));

        $this->choose('yearly', 'eid30');
        $checkout = $this->stripe->sentTo('post', 'checkout/sessions');
        $this->assertSame([['coupon' => 'first-payment-30-off']], $checkout['discounts']);
        $this->assertSame($big->id, $checkout['subscription_data']['metadata']['discount_code_id']);
    }

    public function test_codes_that_are_off_expired_or_used_up_do_not_work(): void
    {
        DiscountCode::factory()->create(['code' => 'OFF', 'is_active' => false]);
        DiscountCode::factory()->create(['code' => 'OLD', 'last_day' => today()->subDay()]);
        $full = DiscountCode::factory()->create(['code' => 'FULL', 'maximum_uses' => 1]);
        $this->subscribe(User::factory()->create(), ['discount_code_id' => $full->id]);
        DiscountCode::factory()->create(['code' => 'TODAY', 'last_day' => today()]);
        $this->actingAs($this->groom->user);

        foreach (['OFF', 'OLD', 'FULL', 'NOTHING'] as $code) {
            $this->get(route('membership.show', ['code' => $code]))->assertInertia(fn (AssertableInertia $page) => $page->where('discount', null)->has('code.problem'));
            $this->choose('monthly', $code)->assertSessionHasErrors('payment');
        }

        $this->assertNull($this->stripe->sentTo('post', 'checkout/sessions'));
        $this->choose('monthly', 'TODAY')->assertRedirect('https://checkout.stripe.com/pay');
    }

    public function test_nobody_can_pay_while_closed_unapproved_or_twice(): void
    {
        $this->actingAs(Profile::factory()->create()->user)->choose('monthly')->assertSessionHasErrors('payment');

        $this->subscribe($this->groom->user);
        $this->actingAs($this->groom->user)->choose('monthly')->assertSessionHasErrors('payment');
        $this->choose('forever')->assertSessionHasErrors('plan');

        app(MembershipSettings::class)->fill(['is_required' => false])->save();
        $this->actingAs(Profile::factory()->approved()->create()->user)->choose('monthly')->assertSessionHasErrors('payment');

        $this->assertNull($this->stripe->sentTo('post', 'checkout/sessions'));
    }

    public function test_a_hidden_package_cannot_be_bought(): void
    {
        $settings = app(MembershipSettings::class);
        $plans = $settings->plans;
        $plans['yearly']['is_shown'] = false;
        $settings->fill(['plans' => $plans])->save();
        $this->actingAs($this->groom->user);

        $this->choose('yearly')->assertSessionHasErrors('plan');
        $this->choose('monthly')->assertRedirect('https://checkout.stripe.com/pay');
    }

    public function test_an_older_payment_page_is_closed_before_a_new_one_opens(): void
    {
        $this->stripe->answers['get checkout/sessions'] = ['object' => 'list', 'data' => [['id' => 'cs_old', 'object' => 'checkout.session']]];

        $this->actingAs($this->groom->user)->choose('monthly');

        $this->assertNotNull($this->stripe->sentTo('post', 'checkout/sessions/cs_old/expire'));
    }

    public function test_coming_back_from_stripe_opens_the_membership(): void
    {
        $this->groom->user->forceFill(['stripe_id' => 'cus_test'])->save();
        $this->stripe->answers['get checkout/sessions/cs_paid'] = ['id' => 'cs_paid', 'object' => 'checkout.session', 'customer' => 'cus_test', 'subscription' => FakeStripe::subscription()];

        $this->actingAs($this->groom->user)->get(route('membership.show', ['paid' => 'cs_paid']))->assertRedirect(route('membership.show'));

        $this->assertTrue($this->groom->user->fresh()->isFullMember());
        $this->get(route('membership.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('current.label', 'Monthly')->where('current.price', '£7.99')->where('current.hasPaymentProblem', false));
    }

    public function test_the_payment_of_somebody_else_opens_nothing(): void
    {
        $this->stripe->answers['get checkout/sessions/cs_paid'] = ['id' => 'cs_paid', 'object' => 'checkout.session', 'customer' => 'cus_other', 'subscription' => FakeStripe::subscription(['customer' => 'cus_other'])];

        foreach ([null, 'cus_test'] as $stripeId) {
            $this->groom->user->forceFill(['stripe_id' => $stripeId])->save();
            $this->actingAs($this->groom->user)->get(route('membership.show', ['paid' => 'cs_paid']));
            $this->assertFalse($this->groom->user->fresh()->isFullMember());
        }
    }

    public function test_messages_from_stripe_open_renew_and_end_a_membership(): void
    {
        $code = DiscountCode::factory()->create();
        $user = $this->groom->user;
        $user->forceFill(['stripe_id' => 'cus_test'])->save();

        $this->webhook('customer.subscription.created', FakeStripe::subscription(['metadata' => ['type' => 'default', 'plan' => 'yearly', 'discount_code_id' => (string) $code->id]]))->assertOk();
        $this->assertTrue($user->fresh()->isFullMember());
        $this->assertSame(1, $code->subscriptions()->count());

        $this->webhook('customer.subscription.updated', FakeStripe::subscription(['status' => 'past_due']))->assertOk();
        $this->assertFalse($user->fresh()->isFullMember());

        $this->webhook('customer.subscription.updated', FakeStripe::subscription())->assertOk();
        $this->assertTrue($user->fresh()->isFullMember());

        $this->webhook('customer.subscription.deleted', FakeStripe::subscription(['status' => 'canceled']))->assertOk();
        $this->assertFalse($user->fresh()->isFullMember());
        $this->assertDatabaseCount('subscriptions', 1);
    }

    public function test_the_member_and_the_team_hear_once_what_happens_to_the_membership(): void
    {
        Notification::fake();
        $member = $this->groom->user;
        $member->forceFill(['stripe_id' => 'cus_test'])->save();
        $superAdmin = User::factory()->create()->assignRole('super-admin');
        $subjects = fn (): array => Notification::sent($member, MembershipNews::class)->pluck('subject')->all();

        $this->webhook('customer.subscription.created', FakeStripe::subscription(['status' => 'incomplete']));
        $this->assertSame([], $subjects());

        foreach ([['active', 'updated'], ['active', 'updated'], ['past_due', 'updated'], ['past_due', 'updated'], ['active', 'updated'], ['canceled', 'deleted'], ['canceled', 'deleted']] as [$status, $event]) {
            $this->webhook("customer.subscription.{$event}", FakeStripe::subscription(['status' => $status]))->assertOk();
        }

        $this->assertSame(['Your membership is open', 'We could not take your payment', 'Your membership has ended'], $subjects());
        Notification::assertSentToTimes($superAdmin, TeamAlert::class, 1);
    }

    public function test_forged_messages_are_refused(): void
    {
        $this->groom->user->forceFill(['stripe_id' => 'cus_test'])->save();

        $this->webhook('customer.subscription.created', FakeStripe::subscription(), 'whsec_wrong')->assertForbidden();
        $this->postJson(route('stripe.webhook'), ['type' => 'customer.subscription.created'])->assertForbidden();

        app(MembershipSettings::class)->fill(['test_webhook_secret' => null])->save();
        $this->webhook('customer.subscription.created', FakeStripe::subscription(), '')->assertForbidden();

        $this->assertDatabaseEmpty('subscriptions');
    }

    public function test_a_member_cancels_and_changes_their_mind(): void
    {
        $this->subscribe($this->groom->user)->items()->create(['stripe_id' => 'si_test', 'stripe_product' => 'prod_test', 'stripe_price' => 'price_test', 'quantity' => 1]);
        $this->stripe->answers['get subscription_items/si_test'] = FakeStripe::subscription()['items']['data'][0];
        $this->stripe->answers['post subscriptions/sub_1'] = FakeStripe::subscription(['id' => 'sub_1', 'cancel_at_period_end' => true]);

        $this->actingAs($this->groom->user)->delete(route('membership.destroy'))->assertSessionHas('status');

        $this->assertTrue($this->groom->user->fresh()->subscription()->onGracePeriod());
        $this->assertTrue($this->groom->user->fresh()->isFullMember());

        $this->stripe->answers['post subscriptions/sub_1'] = FakeStripe::subscription(['id' => 'sub_1']);
        $this->patch(route('membership.update'));

        $this->assertFalse($this->groom->user->fresh()->subscription()->canceled());
    }

    public function test_a_cancelled_membership_always_has_a_last_day(): void
    {
        $this->subscribe($this->groom->user, ['renews_at' => now()->addDays(10)]);
        $this->stripe->answers['post subscriptions/sub_1'] = FakeStripe::subscription(['id' => 'sub_1', 'cancel_at_period_end' => true]);

        $this->actingAs($this->groom->user)->delete(route('membership.destroy'));

        $this->assertTrue($this->groom->user->fresh()->subscription()->ends_at->isSameDay(now()->addDays(10)));
    }

    public function test_deleting_an_account_stops_the_payments_first(): void
    {
        $user = $this->groom->user;
        $this->subscribe($user);
        $this->stripe->isDown = true;

        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasErrors('payment');
        $this->assertModelExists($user);
        $this->assertAuthenticatedAs($user);

        $this->stripe->isDown = false;
        $this->delete(route('profile.destroy'), ['password' => 'password']);

        $this->assertNotNull($this->stripe->sentTo('delete', 'subscriptions/sub_1'));
        $this->assertModelMissing($user);
        $this->assertDatabaseEmpty('subscriptions');
    }

    public function test_only_full_members_write_first_but_everybody_can_answer(): void
    {
        $bride = Profile::factory()->approved()->create(['gender' => 'female']);
        $this->groom->user->befriend($bride->user);
        $bride->user->acceptFriendRequest($this->groom->user);

        $this->actingAs($this->groom->user)->post(route('messages.store', $bride), ['body' => 'Salam'])->assertSessionHasErrors('body');
        $this->get(route('messages.show', $bride))->assertInertia(fn (AssertableInertia $page) => $page->where('chat.mayWrite', false));

        $this->subscribe($bride->user);
        $this->actingAs($bride->user)->post(route('messages.store', $this->groom), ['body' => 'Salam'])->assertSessionHasNoErrors();

        $this->actingAs($this->groom->user)->post(route('messages.store', $bride), ['body' => 'Wa alaikum salam'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('messages', 2);
    }

    public function test_the_free_search_ignores_advanced_filters_and_best_match_order(): void
    {
        Profile::factory()->approved()->create(['gender' => 'female', 'education' => 'gcse']);
        $newest = Profile::factory()->approved()->create(['gender' => 'female', 'education' => 'masters']);
        $this->actingAs($this->groom->user);

        $this->get(route('members.index', ['education' => ['gcse']]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('isLimited', true)->where('sort', 'newest')->where('members.total', 2)->where('members.data.0.id', $newest->id));

        $this->subscribe($this->groom->user);
        $this->get(route('members.index', ['education' => ['gcse']]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('isLimited', false)->where('sort', 'match')->where('members.total', 1));
    }

    #[DataProvider('freeMatches')]
    public function test_free_members_see_some_matches_and_everything_the_team_suggests(int $free, int $shown): void
    {
        app(MembershipSettings::class)->fill(['free_matches' => $free])->save();
        $brides = Profile::factory()->approved()->count(4)->create(['gender' => 'female']);
        MatchSuggestion::introduce($this->groom, $brides[0], User::factory()->create(), null);

        $this->actingAs($this->groom->user)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('matches', $shown)->where('matches.0.id', $brides[0]->id)
            ->where('matchCount', 4)->where('lockedMatches', 4 - $shown));

        $this->subscribe($this->groom->user);
        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->has('matches', 4)->where('lockedMatches', 0));
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function freeMatches(): array
    {
        return ['none' => [0, 1], 'two' => [2, 3]];
    }

    public function test_everything_is_free_while_membership_is_off(): void
    {
        $this->assertFalse($this->groom->user->isFullMember());

        app(MembershipSettings::class)->fill(['is_required' => false])->save();

        $this->assertTrue($this->groom->user->isFullMember());
        $this->get(route('pricing'))->assertSee('Payments are not open yet')->assertSee('£7.99')->assertSee('£39.99')->assertSee('£59.99');
    }

    private function choose(string $plan, string $code = ''): TestResponse
    {
        return $this->post(route('membership.store'), ['plan' => $plan, 'code' => $code]);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function subscribe(User $user, array $details = []): Subscription
    {
        $number = Subscription::count() + 1;

        return tap($user->subscriptions()->create([
            'type' => 'default', 'stripe_id' => "sub_{$number}", 'stripe_status' => 'active', 'stripe_price' => 'price_test', 'quantity' => 1, 'plan' => 'monthly', 'amount' => 799, ...$details,
        ]), fn () => $user->unsetRelation('subscriptions'));
    }

    /**
     * @param  array<string, mixed>  $subscription
     */
    private function webhook(string $type, array $subscription, string $secret = 'whsec_test'): TestResponse
    {
        $body = json_encode(['id' => 'evt_test', 'type' => $type, 'data' => ['object' => $subscription]]);
        $time = time();

        return $this->call('POST', route('stripe.webhook'), server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$time},v1=".hash_hmac('sha256', "{$time}.{$body}", $secret),
        ], content: $body);
    }
}
