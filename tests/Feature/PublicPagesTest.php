<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use App\Models\Profile;
use App\Models\User;
use App\Settings\BrandSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('publicPages')]
    public function test_public_page_is_available_to_guests(string $routeName, string $expectedText): void
    {
        $this->get(route($routeName))->assertOk()->assertSee($expectedText);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function publicPages(): array
    {
        return [
            'home' => ['home', 'A Better Path to Marriage'],
            'about' => ['about', 'What you will find here'],
            'how it works' => ['how-it-works', 'Talk when it is mutual'],
            'pricing' => ['pricing', 'With a membership'],
            'search' => ['search', 'Join to start searching'],
            'success stories' => ['success-stories', 'Share your story'],
            'faqs' => ['faqs', 'Who can see my photos?'],
            'contact' => ['contact', 'Send message'],
            'terms' => ['terms', 'Terms and Conditions'],
            'privacy' => ['privacy', 'Privacy Policy'],
        ];
    }

    public function test_visitors_read_the_refund_rule_before_they_join(): void
    {
        foreach (['pricing', 'faqs'] as $page) {
            $this->get(route($page))->assertSee('except where UK consumer law gives you the right to a refund');
        }
    }

    public function test_contact_form_sends_the_message_with_a_reply_address(): void
    {
        Mail::fake();

        $this->from(route('contact'))->post(route('contact.store'), [
            'name' => 'Amina',
            'email' => 'amina@example.com',
            'message' => 'I have a question about membership.',
            'topic' => 'mosque',
        ])->assertRedirect(route('contact'))->assertSessionHas('status');

        Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail): bool => $mail->hasTo(config('mail.contact_address'))
            && $mail->hasSubject('Website enquiry: Mosque partnership')
            && $mail->hasReplyTo('amina@example.com')
            && str_contains($mail->render(), 'I have a question about membership.'));
    }

    public function test_contact_messages_go_to_the_address_the_super_admin_chose(): void
    {
        Mail::fake();
        $message = ['name' => 'Amina', 'email' => 'amina@example.com', 'message' => 'I have a question about membership.'];

        app(BrandSettings::class)->fill(['contact_email' => 'public@example.com'])->save();
        $this->post(route('contact.store'), $message);
        Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail): bool => $mail->hasTo('public@example.com'));

        $this->actingAs(User::factory()->create()->assignRole('super-admin'))
            ->put(route('admin.mail-settings.update'), ['port' => 465, 'contact_recipient' => 'not an address'])->assertSessionHasErrors('contact_recipient');
        $this->put(route('admin.mail-settings.update'), ['port' => 465, 'contact_recipient' => 'team@example.com'])->assertSessionHasNoErrors();
        $this->post(route('contact.store'), $message);
        Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail): bool => $mail->hasTo('team@example.com'));
    }

    public function test_contact_form_rejects_invalid_input(): void
    {
        Mail::fake();

        $this->post(route('contact.store'), ['name' => '', 'email' => 'nope', 'message' => 'short', 'topic' => 'other'])
            ->assertSessionHasErrors(['name', 'email', 'message', 'topic']);

        Mail::assertNothingSent();
    }

    public function test_search_preview_shows_valid_filters_and_drops_invalid_ones(): void
    {
        $this->get(route('search', ['looking_for' => 'bride', 'age_from' => 5, 'location' => '<b>Leeds</b>']))
            ->assertOk()
            ->assertSee('Bride')
            ->assertDontSee('Age from')
            ->assertDontSee('<b>Leeds</b>', false);
    }

    public function test_search_puts_a_reversed_age_range_in_order(): void
    {
        $this->get(route('search', ['age_from' => 40, 'age_to' => 25]))
            ->assertOk()
            ->assertViewHas('filters', ['Age from' => 25, 'Age to' => 40]);
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->get(route('home'))
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_the_header_shows_who_is_logged_in_and_their_own_pages(): void
    {
        $member = Profile::factory()->approved()->create()->user;
        $this->actingAs($member)->get(route('home'))->assertOk()
            ->assertSeeInOrder(['Member', $member->name])
            ->assertSee(route('my-profile.show'))->assertDontSee(route('admin.reviews.index'));

        $admin = User::factory()->create()->assignRole('admin');
        $this->actingAs($admin)->get(route('home'))->assertOk()
            ->assertSeeInOrder(['Admin', $admin->name])
            ->assertSee(route('admin.reviews.index'))->assertDontSee(route('my-profile.show'));
    }

    public function test_the_footer_names_and_links_the_designer(): void
    {
        $this->get(route('home'))->assertSee('href="https://cheapwebsitedesigner.co.uk"', false)->assertSeeText('Designed by CWD');
    }
}
