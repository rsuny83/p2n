<?php

namespace Tests\Feature;

use App\Enums\ProfileStatus;
use App\Models\Profile;
use App\Models\Report;
use App\Models\User;
use App\Notifications\MemberActivity;
use App\Settings\SiteSettings;
use Cmgmyr\Messenger\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Everything between two members: interest, saved members, messages, blocks and reports.
 */
class ContactTest extends TestCase
{
    use RefreshDatabase;

    private Profile $groom;

    private Profile $bride;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->groom = $this->member('Yusuf Khan', 'male');
        $this->bride = $this->member('Aisha Mirza', 'female');
    }

    public function test_interest_is_sent_accepted_and_opens_the_conversation(): void
    {
        $this->as($this->groom)->post(route('interests.store', $this->bride))->assertRedirect();
        Notification::assertSentTo($this->bride->user, fn (MemberActivity $mail): bool => $mail->subject === 'Yusuf is interested in you' && ! str_contains($mail->line, 'Khan'));

        $this->get(route('messages.show', $this->bride))->assertNotFound();
        $this->post(route('messages.store', $this->bride), ['body' => 'Salam'])->assertNotFound();
        $this->patch(route('interests.update', $this->bride), ['answer' => 'accept']);
        $this->assertInterest('sent', $this->groom, $this->bride);

        $this->as($this->bride)->get(route('interests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('totals.received', 1)
            ->where('waiting', ['interests.index' => 1, 'messages.index' => 0])
            ->where('members.0.firstName', 'Yusuf')
            ->where('members.0.interest', 'received'));
        $this->patch(route('interests.update', $this->groom), ['answer' => 'accept'])->assertRedirect();

        Notification::assertSentTo($this->groom->user, fn (MemberActivity $mail): bool => $mail->subject === 'Aisha accepted your interest');
        $this->assertInterest('mutual', $this->groom, $this->bride);
        $this->as($this->groom)->get(route('messages.show', $this->bride))->assertOk();
    }

    public function test_showing_interest_in_somebody_who_was_first_makes_it_mutual(): void
    {
        $this->as($this->groom)->post(route('interests.store', $this->bride));
        $this->as($this->bride)->post(route('interests.store', $this->groom));

        $this->assertInterest('mutual', $this->groom, $this->bride);
        $this->assertDatabaseCount('friendships', 1);
    }

    public function test_a_declined_interest_cannot_be_repeated_but_the_no_can_be_changed(): void
    {
        $this->as($this->groom)->post(route('interests.store', $this->bride));
        $this->as($this->bride)->patch(route('interests.update', $this->groom), ['answer' => 'decline']);
        Notification::assertNothingSentTo($this->groom->user);

        $this->as($this->groom)->post(route('interests.store', $this->bride));
        $this->delete(route('interests.destroy', $this->bride));
        $this->assertInterest('not_accepted', $this->groom, $this->bride);
        $this->assertDatabaseCount('friendships', 1);

        $this->as($this->bride)->patch(route('interests.update', $this->groom), ['answer' => 'accept']);
        $this->assertInterest('mutual', $this->groom, $this->bride);
    }

    public function test_interest_can_be_taken_back_and_the_daily_limit_still_counts_it(): void
    {
        app(SiteSettings::class)->fill(['interests_per_day' => 1])->save();

        $this->as($this->groom)->post(route('interests.store', $this->bride));
        $this->delete(route('interests.destroy', $this->bride));
        $this->assertDatabaseEmpty('friendships');

        $this->post(route('interests.store', $this->bride))->assertSessionHas('status', fn (string $text): bool => str_contains($text, 'tomorrow'));
        $this->assertDatabaseEmpty('friendships');

        $this->travel(1)->day();
        $this->post(route('interests.store', $this->bride));
        $this->assertDatabaseCount('friendships', 1);
    }

    public function test_only_approved_members_meet_and_only_people_they_can_find(): void
    {
        $pending = $this->member('Omar Ali', 'male', ['status' => ProfileStatus::Pending, 'approved_at' => null]);
        $this->as($pending)->post(route('interests.store', $this->bride))->assertRedirect(route('dashboard'));
        $this->get(route('messages.index'))->assertRedirect(route('dashboard'));

        $hidden = $this->member('Hana Demo', 'female', ['is_visible' => false]);
        $sameGender = $this->member('Bilal Demo', 'male');

        foreach ([$hidden, $sameGender, $this->groom] as $member) {
            $this->as($this->groom)->post(route('interests.store', $member))->assertNotFound();
            $this->post(route('favorites.store', $member))->assertNotFound();
        }

        $this->assertDatabaseEmpty('friendships');
    }

    public function test_messages_are_private_counted_and_marked_as_read(): void
    {
        $this->connect();
        $this->as($this->groom)->post(route('messages.store', $this->bride), ['body' => 'Assalamu alaikum'])->assertRedirect();
        $this->post(route('messages.store', $this->bride), ['body' => 'How are you?']);
        $this->post(route('messages.store', $this->bride), ['body' => ' '])->assertSessionHasErrors('body');

        // One email for both, without the text.
        Notification::assertSentToTimes($this->bride->user, MemberActivity::class, 1);

        $this->travel(5)->seconds();
        $this->as($this->bride)->get(route('messages.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('waiting', ['interests.index' => 0, 'messages.index' => 2])
            ->where('conversations.0.unread', 2)
            ->where('conversations.0.preview', 'How are you?'));

        $this->get(route('messages.show', $this->groom))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('chat.messages.0.body', 'Assalamu alaikum')
            ->where('chat.messages.0.isOwn', false)
            ->where('waiting', ['interests.index' => 0, 'messages.index' => 0]));

        $this->as($this->groom)->get(route('messages.show', $this->bride))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('chat.seenUntil', Message::max('id')));

        $this->as($this->member('Zayd Demo', 'male'))->get(route('messages.show', $this->bride))->assertNotFound();
    }

    public function test_nobody_is_told_about_a_message_in_the_chat_they_have_open(): void
    {
        $this->connect();
        $write = fn () => $this->as($this->groom)->post(route('messages.store', $this->bride), ['body' => 'Salam']);
        $told = fn (): int => Notification::sent($this->bride->user, MemberActivity::class)->count();
        $write();
        $this->assertSame(1, $told());

        $this->as($this->bride)->get(route('messages.show', $this->groom));
        $write();
        $this->assertSame(1, $told());

        $this->as($this->bride)->get(route('messages.show', $this->groom));
        $this->travel(1)->minutes();
        $write();
        $this->assertSame(2, $told());
    }

    public function test_conversations_list_the_latest_first_and_people_without_messages_last(): void
    {
        $this->connect();
        $second = $this->member('Hana Demo', 'female');
        $silent = $this->member('Noor Demo', 'female');
        $this->connect($second);
        $this->connect($silent);

        $this->as($this->groom)->post(route('messages.store', $this->bride), ['body' => 'One']);
        $this->post(route('messages.store', $second), ['body' => 'Two']);

        $this->get(route('messages.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('conversations', fn ($list): bool => $list->pluck('firstName')->all() === ['Hana', 'Aisha', 'Noor']));
    }

    public function test_a_change_in_review_keeps_the_conversation_but_a_rejection_closes_it(): void
    {
        $this->connect();
        $this->groom->forceFill(['status' => ProfileStatus::Pending])->save();
        $this->as($this->groom)->post(route('messages.store', $this->bride), ['body' => 'Salam']);
        $this->assertDatabaseCount('messages', 1);

        $this->groom->forceFill(['status' => ProfileStatus::Rejected, 'approved_at' => null])->save();
        $this->as($this->groom)->post(route('messages.store', $this->bride), ['body' => 'Again'])->assertRedirect(route('dashboard'));
        $this->assertDatabaseCount('messages', 1);
    }

    public function test_taking_back_an_interest_stays_on_the_same_page(): void
    {
        $this->as($this->groom)->post(route('interests.store', $this->bride));

        $this->from(route('members.show', $this->bride))->delete(route('interests.destroy', $this->bride))->assertRedirect(route('members.show', $this->bride));
        $this->assertDatabaseEmpty('friendships');
    }

    public function test_ending_the_contact_closes_the_conversation_for_both(): void
    {
        $this->connect();
        $this->as($this->bride)->from(route('messages.show', $this->groom))->delete(route('interests.destroy', $this->groom))->assertRedirect(route('interests.index'));

        $this->get(route('messages.show', $this->groom))->assertNotFound();
        $this->as($this->groom)->post(route('messages.store', $this->bride), ['body' => 'Salam'])->assertNotFound();
    }

    public function test_blocked_people_no_longer_meet_until_the_block_is_undone(): void
    {
        $this->connect();
        $this->as($this->groom)->post(route('messages.store', $this->bride), ['body' => 'Salam']);
        $this->as($this->bride)->post(route('favorites.store', $this->groom));
        $this->post(route('blocks.store', $this->groom))->assertRedirect(route('members.index'));

        foreach ([[$this->bride, $this->groom], [$this->groom, $this->bride]] as [$viewer, $other]) {
            $this->as($viewer)->get(route('members.show', $other))->assertNotFound();
            $this->get(route('messages.show', $other))->assertNotFound();
            $this->post(route('interests.store', $other))->assertNotFound();
            $this->get(route('members.index'))->assertInertia(fn (AssertableInertia $page) => $page->where('members.total', 0)->where('waiting', fn ($counts): bool => $counts['messages.index'] === 0));
        }

        // The blocked person cannot undo it.
        $this->as($this->groom)->delete(route('blocks.destroy', $this->bride));
        $this->get(route('members.show', $this->bride))->assertNotFound();

        $this->as($this->bride)->get(route('profile.edit'))->assertInertia(fn (AssertableInertia $page) => $page->where('profile.blocked.0.firstName', 'Yusuf'));
        $this->delete(route('blocks.destroy', $this->groom));
        $this->get(route('members.show', $this->groom))->assertInertia(fn (AssertableInertia $page) => $page->where('member.interest', 'none')->where('member.isSaved', false));
    }

    public function test_saved_members_are_a_private_list(): void
    {
        $this->as($this->groom)->post(route('favorites.store', $this->bride));
        $this->post(route('favorites.store', $this->bride));
        $this->assertDatabaseCount('interactions', 1);

        $this->get(route('interests.index', ['show' => 'saved']))->assertInertia(fn (AssertableInertia $page) => $page->where('totals.saved', 1)->where('members.0.isSaved', true));
        Notification::assertNothingSent();

        $this->delete(route('favorites.destroy', $this->bride));
        $this->assertDatabaseEmpty('interactions');
    }

    public function test_mutual_interest_opens_private_photos_and_hidden_profiles(): void
    {
        $this->bride->update(['photo_privacy' => 'accepted']);
        $this->bride->forceFill(['is_visible' => false])->save();
        $this->as($this->groom)->get(route('members.show', $this->bride))->assertNotFound();

        $this->connect();
        $this->get(route('members.show', $this->bride))->assertOk();
    }

    public function test_members_and_the_site_can_switch_the_emails_off(): void
    {
        $this->as($this->bride)->patch(route('member-choices.update'), ['email_interests' => false])->assertSessionHasNoErrors();
        $this->as($this->groom)->post(route('interests.store', $this->bride));

        app(SiteSettings::class)->fill(['email_interests' => false])->save();
        $this->post(route('interests.store', $hana = $this->member('Hana Demo', 'female')));

        $this->assertDatabaseCount('friendships', 2);
        foreach ([$this->bride, $hana] as $member) {
            Notification::assertSentTo($member->user, fn (MemberActivity $notice, array $channels): bool => $channels === ['database']);
        }
    }

    public function test_reports_reach_the_team_who_can_close_them(): void
    {
        $this->as($this->groom)->post(route('reports.store', $this->bride), ['reason' => 'other'])->assertSessionHasErrors('details');
        $this->post(route('reports.store', $this->bride), ['reason' => 'fake', 'details' => 'Photos from the internet']);
        $this->post(route('reports.store', $this->bride), ['reason' => 'money']);
        $this->assertDatabaseCount('reports', 1);
        $this->get(route('admin.reports.index'))->assertForbidden();

        Report::factory()->create(['reported_id' => $this->bride->user_id]);
        $report = Report::firstWhere('reporter_id', $this->groom->user_id);

        $this->actingAs(User::factory()->create()->assignRole('admin'))->get(route('admin.reports.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('totals', ['open' => 2, 'handled' => 0])
            ->where('reports.data.0.reason', 'Asks for money')
            ->where('reports.data.0.aboutMember', 2)
            ->where('waiting', fn ($counts): bool => $counts['admin.reports.index'] === 2));

        $this->put(route('admin.reports.update', $report), ['team_note' => 'Spoke with her'])->assertRedirect();
        $this->get(route('admin.reports.index', ['show' => 'handled']))->assertInertia(fn (AssertableInertia $page) => $page->where('reports.data.0.teamNote', 'Spoke with her'));
    }

    public function test_members_can_report_casual_dating_and_misuse_of_personal_information(): void
    {
        $this->as($this->groom)->post(route('reports.store', $this->bride), ['reason' => 'casual'])->assertSessionHasNoErrors();
        $this->as($this->bride)->post(route('reports.store', $this->groom), ['reason' => 'misuse'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reports', ['reported_id' => $this->bride->user_id, 'reason' => 'casual']);
        $this->assertDatabaseHas('reports', ['reported_id' => $this->groom->user_id, 'reason' => 'misuse']);
    }

    public function test_deleting_an_account_removes_its_conversations_and_interests(): void
    {
        $this->connect();
        $this->as($this->groom)->post(route('messages.store', $this->bride), ['body' => 'Salam']);
        $this->post(route('favorites.store', $this->bride));

        $this->bride->user->fresh()->delete();

        foreach (['friendships', 'threads', 'messages', 'participants', 'interactions'] as $table) {
            $this->assertDatabaseEmpty($table);
        }
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    private function member(string $name, string $gender, array $answers = []): Profile
    {
        return tap(Profile::factory()->approved()->for(User::factory()->create(['name' => $name])->assignRole('member'))->make(['gender' => $gender])->forceFill($answers))->save();
    }

    private function as(Profile $member): static
    {
        return $this->actingAs($member->user->fresh());
    }

    /**
     * Mutual interest between the groom and somebody.
     */
    private function connect(?Profile $other = null): void
    {
        $other ??= $this->bride;
        $this->groom->user->befriend($other->user);
        $other->user->acceptFriendRequest($this->groom->user);
    }

    private function assertInterest(string $expected, Profile $viewer, Profile $other): void
    {
        $this->as($viewer)->get(route('members.show', $other))->assertInertia(fn (AssertableInertia $page) => $page->where('member.interest', $expected));
    }
}
