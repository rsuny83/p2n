<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

/**
 * Small but important news about the account itself.
 */
class AccountNotice extends SiteNotification
{
    private function __construct(public string $icon, public string $subject, public string $line, public string $button, public string $url) {}

    public static function passwordChanged(): self
    {
        return new self('account', 'Your password was changed', 'Somebody has just changed the password of your account. Was it you? Then everything is fine. If not, choose a new password now and tell us.', 'Choose a new password', route('password.request'));
    }

    public static function emailChanged(string $newEmail): self
    {
        return new self('account', 'Your email address was changed', "Your account now uses {$newEmail}. Our emails go there from now on. If this was not you, please tell us straight away.", 'Contact us', route('contact'));
    }

    public static function reportHandled(): self
    {
        return new self('report', 'Our team has looked into your report', 'Thank you for telling us. Our team has looked into your report and done what was needed. We do not share the details, to be fair to everybody.', 'Open my dashboard', route('dashboard'));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject)
            ->greeting('Assalamu alaikum,')
            ->line($this->line)
            ->action($this->button, $this->url);
    }

    protected function notice(object $notifiable): array
    {
        return ['icon' => $this->icon, 'title' => $this->subject, 'url' => $this->button === 'Choose a new password' ? route('profile.edit') : $this->url];
    }
}
