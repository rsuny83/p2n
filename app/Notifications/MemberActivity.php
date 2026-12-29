<?php

namespace App\Notifications;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells a member what another member did. Only the first name is shared, and never the text of a message.
 */
class MemberActivity extends SiteNotification
{
    private function __construct(public User $about, public string $icon, public string $subject, public string $line, public string $button, public string $url) {}

    public static function interestReceived(User $from): self
    {
        return new self($from, 'interest', "{$from->firstName()} is interested in you", "{$from->firstName()} has read your profile and would like to get to know you.", 'See the interest', route('interests.index'));
    }

    public static function matchSuggested(User $suggested, Profile $profile): self
    {
        return new self($suggested, 'suggestion', "Our team suggests {$suggested->firstName()}", "Our team has looked at your profile and thinks that you and {$suggested->firstName()} may fit well. Take a look, and decide in your own time.", 'Open the profile', route('members.show', $profile));
    }

    public static function interestAccepted(User $from, Profile $profile): self
    {
        return new self($from, 'interest', "{$from->firstName()} accepted your interest", "Your interest is mutual, alhamdulillah. You and {$from->firstName()} can now write to each other.", 'Say salam', route('messages.show', $profile));
    }

    public static function messageReceived(User $from, Profile $profile): self
    {
        return new self($from, 'message', "New message from {$from->firstName()}", "{$from->firstName()} has written to you.", 'Read the message', route('messages.show', $profile));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject)
            ->greeting("Assalamu alaikum {$notifiable->firstName()},")
            ->line($this->line)
            ->action($this->button, $this->url)
            ->line('You can switch these emails off in your settings.');
    }

    protected function notice(object $notifiable): array
    {
        return ['icon' => $this->icon, 'title' => $this->subject, 'url' => $this->url, 'about' => $this->about->id];
    }
}
