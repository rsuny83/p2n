<?php

namespace App\Notifications;

use App\Enums\ProfileStatus;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells a member the result of a review. The decision is null when only photos or the identity check were judged.
 */
class ProfileReviewed extends SiteNotification
{
    public function __construct(
        public ?ProfileStatus $decision,
        public int $rejectedPhotos = 0,
        public ?string $reason = null,
        public bool $needsNewIdentity = false,
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->greeting("Assalamu alaikum {$notifiable->name},");

        match ($this->decision) {
            ProfileStatus::Approved => $message->subject('Your profile is approved')
                ->line('Our team has read your marriage profile and approved it.'),
            ProfileStatus::Rejected => $message->subject('Your profile needs a change')
                ->line('Our team has read your marriage profile. It needs a change before other members can see it.'),
            default => $message->subject($this->needsNewIdentity ? 'Please send your identity check again' : 'One of your photos needs a change'),
        };

        if ($this->rejectedPhotos > 0) {
            $message->line($this->rejectedPhotos === 1
                ? 'We could not accept one of your photos. Other members do not see it.'
                : "We could not accept {$this->rejectedPhotos} of your photos. Other members do not see them.");
        }

        if ($this->needsNewIdentity) {
            $message->line('We could not use the picture you sent to show who you are. We have deleted it. Please send a new one.');
        }

        if (filled($this->reason)) {
            $message->line("Note from our team: {$this->reason}");
        }

        if ($this->needsNewIdentity && $this->decision !== ProfileStatus::Rejected) {
            return $message->action('Send a new picture', route('identity-check.show'));
        }

        return $this->decision === ProfileStatus::Rejected || $this->rejectedPhotos > 0
            ? $message->action('Update my profile', route('my-profile.edit'))
            : $message->action('Open my dashboard', route('dashboard'));
    }

    protected function notice(object $notifiable): array
    {
        $mail = $this->toMail($notifiable);

        return ['icon' => 'review', 'title' => $mail->subject, 'url' => $mail->actionUrl];
    }
}
