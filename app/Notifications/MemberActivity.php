<?php

namespace App\Notifications;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a member what another member did. Only the first name is shared, and never the text of a message.
 */
class MemberActivity extends Notification
{
    private function __construct(public string $subject, public string $line, public string $button, public string $url) {}

    public static function interestReceived(User $from): self
    {
        return new self("{$from->firstName()} is interested in you", "{$from->firstName()} has read your profile and would like to get to know you.", 'See the interest', route('interests.index'));
    }

    public static function matchSuggested(User $suggested, Profile $profile): self
    {
        return new self("Our team suggests {$suggested->firstName()}", "Our team has looked at your profile and thinks that you and {$suggested->firstName()} may fit well. Take a look, and decide in your own time.", 'Open the profile', route('members.show', $profile));
    }

    public static function interestAccepted(User $from, Profile $profile): self
    {
        return new self("{$from->firstName()} accepted your interest", "Your interest is mutual, alhamdulillah. You and {$from->firstName()} can now write to each other.", 'Say salam', route('messages.show', $profile));
    }

    public static function messageReceived(User $from, Profile $profile): self
    {
        return new self("New message from {$from->firstName()}", "{$from->firstName()} has written to you.", 'Read the message', route('messages.show', $profile));
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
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
}
