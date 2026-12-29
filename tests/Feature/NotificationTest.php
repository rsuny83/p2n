<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\Report;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\AccountNotice;
use App\Notifications\MemberActivity;
use App\Notifications\MembershipNews;
use App\Notifications\TeamAlert;
use App\Settings\SiteSettings;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The bell, and the emails that tell the same news.
 */
class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private Profile $groom;

    private Profile $bride;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutDefer();
        $this->groom = $this->member('Yusuf Khan', 'male');
        $this->bride = $this->member('Aisha Mirza', 'female');
        $this->superAdmin = User::factory()->create()->assignRole('super-admin');
    }

    public function test_the_bell_shows_the_news_until_it_is_opened(): void
    {
        $this->actingAs($this->groom->user)->post(route('interests.store', $this->bride));

        $this->actingAs($this->bride->user)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('notices.unread', 1)
            ->where('notices.latest.0.title', 'Yusuf is interested in you')
            ->where('notices.latest.0.url', route('interests.index', absolute: false))
            ->where('notices.latest.0.isNew', true));

        $this->patch(route('notices.update'))->assertRedirect();

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('notices.unread', 0)->where('notices.latest.0.isNew', false));
    }

    public function test_guests_have_no_bell(): void
    {
        $this->patch(route('notices.update'))->assertRedirect(route('login'));
    }

    public function test_reading_a_conversation_removes_the_mark_of_its_messages_only(): void
    {
        $this->groom->user->befriend($this->bride->user);
        $this->bride->user->acceptFriendRequest($this->groom->user);
        $this->actingAs($this->groom->user)->post(route('messages.store', $this->bride), ['body' => 'Salam']);
        $this->post(route('messages.store', $this->bride), ['body' => 'How are you?']);
        $this->bride->user->notify(AccountNotice::passwordChanged());
        $this->assertSame(2, $this->bride->user->unreadNotifications()->count());

        $this->actingAs($this->bride->user)->get(route('messages.show', $this->groom))->assertOk();

        $this->assertSame(['account'], $this->bride->user->unreadNotifications()->get()->pluck('data.icon')->all());
    }

    public function test_news_about_somebody_disappears_after_a_block_and_with_the_account(): void
    {
        $this->actingAs($this->groom->user)->post(route('interests.store', $this->bride));
        $this->actingAs($this->bride->user)->post(route('blocks.store', $this->groom));
        $this->assertSame(0, $this->bride->user->notifications()->count());

        $this->groom->user->notify(AccountNotice::passwordChanged());
        $this->groom->user->delete();
        $this->assertDatabaseEmpty('notifications');
    }

    public function test_the_team_hears_of_a_new_profile_once_it_can_be_decided(): void
    {
        Notification::fake();
        Storage::fake('identity');
        $reviewer = User::factory()->create()->assignRole('admin');
        app(SiteSettings::class)->fill(['require_identity_check' => true])->save();
        $profile = Profile::factory()->create();
        $profile->user->assignRole('member');

        $profile->alertTeam();
        Notification::assertNothingSent();

        $picture = fn () => $this->actingAs($profile->user->fresh())->post(route('identity-check.store'), ['kind' => 'selfie', 'picture' => UploadedFile::fake()->image('me.jpg', 600, 600)])->assertSessionHasNoErrors();
        $picture();
        $picture();

        Notification::assertSentToTimes($reviewer, TeamAlert::class, 1);
        Notification::assertSentToTimes($this->superAdmin, TeamAlert::class, 1);
        Notification::assertNotSentTo($this->bride->user, TeamAlert::class);
    }

    public function test_a_report_reaches_the_team_and_the_reporter_hears_when_it_is_closed(): void
    {
        Notification::fake();
        $this->actingAs($this->groom->user);
        $this->post(route('reports.store', $this->bride), ['reason' => 'fake']);
        $this->post(route('reports.store', $this->bride), ['reason' => 'money']);
        Notification::assertSentToTimes($this->superAdmin, TeamAlert::class, 1);

        $this->actingAs($this->superAdmin);
        $this->put(route('admin.reports.update', Report::sole()), ['team_note' => 'Spoke with her']);
        $this->put(route('admin.reports.update', Report::sole()), ['team_note' => 'Spoke with her twice']);

        Notification::assertSentToTimes($this->groom->user, AccountNotice::class, 1);
        Notification::assertNotSentTo($this->bride->user, AccountNotice::class);
    }

    public function test_the_site_can_switch_the_emails_to_the_team_off_but_not_the_bell(): void
    {
        Notification::fake();
        app(SiteSettings::class)->fill(['email_team' => false])->save();

        $this->actingAs($this->groom->user)->post(route('reports.store', $this->bride), ['reason' => 'fake']);

        Notification::assertSentTo($this->superAdmin, fn (TeamAlert $alert, array $channels): bool => $channels === ['database']);
    }

    public function test_a_new_password_is_confirmed(): void
    {
        Notification::fake();

        $this->actingAs($this->groom->user)->put(route('password.update'), ['current_password' => 'password', 'password' => 'New-Password-123', 'password_confirmation' => 'New-Password-123'])->assertSessionHasNoErrors();

        Notification::assertSentTo($this->groom->user, fn (AccountNotice $notice, array $channels): bool => $notice->subject === 'Your password was changed' && in_array('mail', $channels, true));
    }

    public function test_a_new_email_address_is_told_to_the_old_one_and_must_be_confirmed(): void
    {
        Notification::fake();
        $oldEmail = $this->groom->user->email;

        $this->actingAs($this->groom->user)->patch(route('profile.update'), ['name' => 'Yusuf Khan', 'email' => 'new@example.com'])->assertSessionHasNoErrors();

        Notification::assertSentTo(new AnonymousNotifiable, AccountNotice::class, fn (AccountNotice $notice, array $channels, AnonymousNotifiable $to): bool => $to->routes['mail'] === $oldEmail);
        Notification::assertSentTo($this->groom->user, VerifyEmail::class);

        Notification::fake();
        $this->patch(route('profile.update'), ['name' => 'Yusuf Ali', 'email' => 'new@example.com']);
        Notification::assertNothingSent();
    }

    public function test_only_long_memberships_get_a_reminder_a_week_before_they_renew(): void
    {
        Notification::fake();
        $yearly = $this->subscriber(['plan' => 'yearly']);
        $others = [
            $this->subscriber(['plan' => 'monthly']),
            $this->subscriber(['plan' => 'yearly', 'renews_at' => now()->addDays(8)]),
            $this->subscriber(['plan' => 'yearly', 'ends_at' => now()->addDays(7)]),
        ];

        $this->artisan('app:send-renewal-reminders')->assertSuccessful();

        Notification::assertSentTo($yearly, fn (MembershipNews $news): bool => str_contains($news->subject, now()->addDays(7)->format('j F')) && str_contains($news->lines[0], '£59.99'));
        Notification::assertNotSentTo($others, MembershipNews::class);
    }

    public function test_every_email_can_be_written(): void
    {
        $subscription = Subscription::firstWhere('user_id', $this->subscriber(['plan' => 'yearly', 'ends_at' => now()->addDays(7)])->id);
        $report = Report::factory()->create(['reported_id' => $this->bride->user_id]);

        $emails = [
            MemberActivity::interestReceived($this->bride->user), MemberActivity::interestAccepted($this->bride->user, $this->bride),
            MemberActivity::messageReceived($this->bride->user, $this->bride), MemberActivity::matchSuggested($this->bride->user, $this->bride),
            TeamAlert::profileWaiting($this->bride), TeamAlert::reportReceived($report), TeamAlert::membershipStarted($this->bride->user, 'Yearly'),
            MembershipNews::started($subscription), MembershipNews::renewsSoon($subscription), MembershipNews::paymentFailed(), MembershipNews::cancelled($subscription), MembershipNews::ended(),
            AccountNotice::passwordChanged(), AccountNotice::emailChanged('new@example.com'), AccountNotice::reportHandled(),
        ];

        foreach ($emails as $email) {
            $this->assertStringContainsString('Assalamu alaikum', (string) $email->toMail($this->groom->user)->render());
            $this->assertStringStartsWith('/', $email->toDatabase($this->groom->user)['url']);
        }
    }

    private function member(string $name, string $gender): Profile
    {
        $user = User::factory()->create(['name' => $name]);

        return Profile::factory()->approved()->for($user->assignRole('member'))->create(['gender' => $gender]);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function subscriber(array $details): User
    {
        $user = User::factory()->create();
        $user->subscriptions()->create([
            'type' => 'default', 'stripe_id' => "sub_{$user->id}", 'stripe_status' => 'active', 'stripe_price' => 'price_test', 'quantity' => 1, 'amount' => 5999, 'renews_at' => now()->addDays(7), ...$details,
        ]);

        return $user;
    }
}
