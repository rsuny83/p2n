<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells a member that the team suspended, reopened or removed the account.
 */
class AccountDecision extends SiteNotification
{
    private function __construct(public string $decision, public ?string $reason = null, public ?string $note = null) {}

    public static function suspended(string $reason, ?string $note): self
    {
        return new self('suspended', $reason, $note);
    }

    public static function restored(): self
    {
        return new self('restored');
    }

    public static function removed(string $reason, ?string $note): self
    {
        return new self('removed', $reason, $note);
    }

    /**
     * Nobody can open the bell of a closed account.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->decision === 'restored' ? parent::via($notifiable) : ['mail'];
    }

    protected function notice(object $notifiable): array
    {
        return ['icon' => 'account', 'title' => 'Your account is open again', 'url' => route('dashboard')];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->greeting("Assalamu alaikum {$notifiable->name},");

        if ($this->decision === 'restored') {
            return $message->subject('Your account is open again')
                ->line('Our team has opened your account again. You can log in as before.')
                ->action('Log in', route('login'));
        }

        $message = $this->decision === 'suspended'
            ? $message->subject('Your account is suspended')
                ->line('Our team has suspended your account. You cannot log in, and other members do not see your profile.')
            : $message->subject('Your account has been removed')
                ->line('Our team has removed your account, with your profile, photos and messages.');

        $message->line("Reason: {$this->reason}.");

        if (filled($this->note)) {
            $message->line("Note from our team: {$this->note}");
        }

        return $message->line('Do you think this is a mistake? Please write to us.')->action('Contact us', route('contact'));
    }
}
