<?php

namespace Tests\Feature\Admin;

use App\Enums\ProfileStatus;
use App\Models\Profile;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\AccountDecision;
use App\Services\Connections;
use App\Services\Conversations;
use App\Settings\MembershipSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\FakeStripe;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    use RefreshDatabase;

    private Profile $groom;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutDefer();
        Notification::fake();
        app(MembershipSettings::class)->fill(['test_secret' => 'sk_test_1'])->save();
        $this->groom = Profile::factory()->approved()->for(User::factory()->create(['name' => 'Bilal Khan', 'email' => 'bilal@example.org']))->create(['gender' => 'male', 'city' => 'Leeds']);
        $this->groom->user->assignRole('member');
    }

    public function test_members_cannot_manage_members(): void
    {
        $other = Profile::factory()->create();
        $this->actingAs($this->groom->user);

        $this->get(route('admin.members.index'))->assertForbidden();
        $this->patch(route('admin.members.update', $other), ['is_suspended' => true, 'reason' => 'fake'])->assertForbidden();
        $this->delete(route('admin.members.destroy', $other), ['reason' => 'fake'])->assertForbidden();
    }

    public function test_the_team_finds_members_in_every_state(): void
    {
        Profile::factory()->draft()->create(['city' => 'London']);
        $this->actingAsAdmin();

        $this->get(route('admin.members.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('counts.all', 2)->where('counts.approved', 1)->where('counts.draft', 1)->has('members.data', 2));
        $this->get(route('admin.members.index', ['show' => 'draft']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('members.data', 1)->where('members.data.0.status', 'draft'));
        $this->get(route('admin.members.index', ['search' => 'bilal@']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('counts.all', 1)->where('members.data.0.name', 'Bilal Khan'));
    }

    public function test_a_suspended_member_is_locked_out_and_gone_for_others_until_the_account_opens_again(): void
    {
        $bride = Profile::factory()->approved()->create(['gender' => 'female']);
        $bride->user->befriend($this->groom->user);
        $this->groom->user->acceptFriendRequest($bride->user);
        (new Conversations($this->groom->user, new Connections($this->groom->user)))->send($bride, 'Assalamu alaikum');
        $unread = fn (): int => (new Conversations($bride->user, new Connections($bride->user)))->unreadCount();
        $this->assertSame(1, $unread());
        $this->actingAsAdmin();

        $this->patch(route('admin.members.update', $this->groom), ['is_suspended' => true])->assertSessionHasErrors('reason');
        $this->patch(route('admin.members.update', $this->groom), ['is_suspended' => true, 'reason' => 'harassment', 'note' => 'Please be kind.'])->assertSessionHasNoErrors();

        $this->assertSame(ProfileStatus::Suspended, $this->groom->fresh()->status);
        Notification::assertSentTo($this->groom->user, fn (AccountDecision $mail): bool => $mail->decision === 'suspended'
            && str_contains((string) $mail->toMail($this->groom->user)->render(), 'Please be kind.'));
        $this->get(route('admin.reviews.show', $this->groom))->assertOk();
        $this->put(route('admin.reviews.update', $this->groom), [])->assertForbidden();

        $this->actingAs($bride->user);
        $this->get(route('members.show', $this->groom))->assertNotFound();
        $this->get(route('messages.show', $this->groom))->assertNotFound();
        $this->post(route('messages.store', $this->groom), ['body' => 'Hello'])->assertNotFound();
        $this->assertSame(0, $unread());

        $this->actingAs($this->groom->user->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post(route('login'), ['email' => 'bilal@example.org', 'password' => 'password']);
        $this->get(route('dashboard'))->assertRedirect(route('login'))->assertSessionHas('status');
        $this->assertGuest();

        $this->actingAsAdmin()->patch(route('admin.members.update', $this->groom), ['is_suspended' => false])->assertSessionHasNoErrors();
        $this->assertSame(ProfileStatus::Approved, $this->groom->fresh()->status);
        $this->actingAs($this->groom->user->fresh())->get(route('dashboard'))->assertOk();
        $this->actingAs($bride->user)->get(route('messages.show', $this->groom))->assertOk();
    }

    public function test_a_suspended_member_pays_no_more(): void
    {
        $stripe = FakeStripe::start();
        $subscription = $this->subscribe();
        $stripe->answers['post subscriptions/sub_1'] = FakeStripe::subscription(['id' => 'sub_1', 'cancel_at_period_end' => true]);

        $this->actingAsAdmin()->patch(route('admin.members.update', $this->groom), ['is_suspended' => true, 'reason' => 'scam'])->assertSessionHasNoErrors();

        $this->assertNotNull($stripe->sentTo('post', 'subscriptions/sub_1'));
        $this->assertTrue($subscription->fresh()->canceled());
    }

    public function test_a_removed_member_is_gone_with_the_membership_and_hears_why(): void
    {
        $stripe = FakeStripe::start();
        $this->subscribe();
        $stripe->answers['delete subscriptions/sub_1'] = FakeStripe::subscription(['id' => 'sub_1', 'status' => 'canceled']);
        $user = $this->groom->user;

        $this->actingAsAdmin()->delete(route('admin.members.destroy', $this->groom), ['reason' => 'fake'])->assertSessionHasNoErrors();

        $this->assertModelMissing($user);
        $this->assertModelMissing($this->groom);
        $this->assertNotNull($stripe->sentTo('delete', 'subscriptions/sub_1'));
        Notification::assertSentTo($user, fn (AccountDecision $mail): bool => $mail->decision === 'removed');
    }

    public function test_the_team_cannot_lock_out_a_colleague(): void
    {
        $this->groom->user->assignRole('admin');
        $this->actingAsAdmin();

        $this->patch(route('admin.members.update', $this->groom), ['is_suspended' => true, 'reason' => 'fake'])->assertForbidden();
        $this->delete(route('admin.members.destroy', $this->groom), ['reason' => 'fake'])->assertForbidden();
        $this->assertModelExists($this->groom);
    }

    private function actingAsAdmin(): self
    {
        return $this->actingAs(User::factory()->create()->assignRole('admin'));
    }

    private function subscribe(): Subscription
    {
        $this->groom->user->forceFill(['stripe_id' => 'cus_1'])->save();

        return Subscription::create(['user_id' => $this->groom->user_id, 'type' => 'default', 'stripe_id' => 'sub_1', 'stripe_status' => 'active', 'plan' => 'monthly', 'amount' => 799, 'renews_at' => now()->addMonth()]);
    }
}
