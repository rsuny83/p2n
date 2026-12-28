<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Settings\MailSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MailSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_super_admin_can_open_change_and_test_email_settings(): void
    {
        $this->get(route('admin.mail-settings.edit'))->assertRedirect(route('login'));

        foreach (['member', 'admin'] as $role) {
            $this->actingAs(User::factory()->create()->assignRole($role));

            $this->get(route('admin.mail-settings.edit'))->assertForbidden();
            $this->put(route('admin.mail-settings.update'), $this->account())->assertForbidden();
            $this->post(route('admin.mail-settings.test'), ['test_address' => 'me@example.com'])->assertForbidden();
        }
    }

    public function test_saved_account_is_used_for_sending(): void
    {
        $this->actingAsSuperAdmin()->put(route('admin.mail-settings.update'), $this->account())->assertSessionHasNoErrors();

        $this->app->forgetInstance('mail.manager');
        $mailer = $this->app->make('mail.manager')->mailer();

        $this->assertSame('smtps://mail.example.com', (string) $mailer->getSymfonyTransport());
        $this->assertSame(['address' => 'salam@example.com', 'name' => 'Path2Nikah Team'], config('mail.from'));
    }

    public function test_env_mailer_stays_in_use_until_an_account_is_saved(): void
    {
        $this->app->make('mail.manager');

        $this->assertSame('array', config('mail.default'));
    }

    public function test_password_is_encrypted_and_never_sent_to_the_browser(): void
    {
        $this->actingAsSuperAdmin()->put(route('admin.mail-settings.update'), $this->account());

        $this->assertStringNotContainsString('secret-word', DB::table('settings')->where('group', 'mail')->where('name', 'password')->value('payload'));
        $this->get(route('admin.mail-settings.edit'))
            ->assertDontSee('secret-word')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('hasPassword', true)->missing('settings.password'));
    }

    public function test_empty_password_keeps_the_saved_one_only_for_the_same_account(): void
    {
        $this->actingAsSuperAdmin()->put(route('admin.mail-settings.update'), $this->account());

        $this->put(route('admin.mail-settings.update'), $this->account(['password' => '', 'from_name' => 'New name']))->assertSessionHasNoErrors();
        $this->assertSame('secret-word', app(MailSettings::class)->refresh()->password);

        $this->put(route('admin.mail-settings.update'), $this->account(['password' => '', 'host' => 'mail.other.example']))->assertSessionHasErrors('password');
        $this->assertSame('mail.example.com', app(MailSettings::class)->refresh()->host);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('refusedSettings')]
    public function test_wrong_settings_are_refused(array $overrides, string $field): void
    {
        $this->actingAsSuperAdmin()->put(route('admin.mail-settings.update'), $this->account($overrides))->assertSessionHasErrors($field);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusedSettings(): array
    {
        return [
            'address instead of a server name' => [['host' => 'https://mail.example.com/'], 'host'],
            'unknown port' => [['port' => 22], 'port'],
            'no sender email' => [['from_address' => ''], 'from_address'],
            'extra header in the sender name' => [['from_name' => "Team\r\nBcc: all@example.com"], 'from_name'],
        ];
    }

    public function test_test_email_shows_the_problem_when_the_server_does_not_answer(): void
    {
        $this->actingAsSuperAdmin()->put(route('admin.mail-settings.update'), $this->account(['host' => '127.0.0.1', 'port' => 2525]));

        $this->post(route('admin.mail-settings.test'), ['test_address' => 'me@example.com'])->assertSessionHasErrors('test_address');
    }

    public function test_registration_and_new_links_survive_a_mail_server_that_does_not_answer(): void
    {
        app(MailSettings::class)->fill($this->account(['host' => '127.0.0.1', 'port' => 2525]))->save();

        $this->post('/register', [
            'gender' => 'male', 'date_of_birth' => '1995-01-01', 'city' => 'Leeds', 'name' => 'New Member', 'email' => 'new@example.com',
            'password' => 'password', 'password_confirmation' => 'password', 'consent' => true,
        ])->assertRedirect(route('profile-builder.edit'));
        $this->assertAuthenticated();

        $this->from(route('verification.notice'))->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('status');
    }

    private function actingAsSuperAdmin(): static
    {
        return $this->actingAs(User::factory()->create()->assignRole('super-admin'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function account(array $overrides = []): array
    {
        return [
            'host' => 'mail.example.com',
            'port' => 465,
            'username' => 'salam@example.com',
            'password' => 'secret-word',
            'from_address' => 'salam@example.com',
            'from_name' => 'Path2Nikah Team',
            ...$overrides,
        ];
    }
}
