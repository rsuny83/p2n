<?php

namespace App\Notifications;

use App\Enums\ProfileStatus;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a member the result of a review. The decision is null when only photos were judged.
 */
class ProfileReviewed extends Notification
{
    public function __construct(
        public ?ProfileStatus $decision,
        public int $rejectedPhotos = 0,
        public ?string $reason = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->greeting("Assalamu alaikum {$notifiable->name},");

        match ($this->decision) {
            ProfileStatus::Approved => $message->subject('Your profile is approved')
                ->line('Our team has read your marriage profile and approved it.'),
            ProfileStatus::Rejected => $message->subject('Your profile needs a change')
                ->line('Our team has read your marriage profile. It needs a change before other members can see it.'),
            default => $message->subject('One of your photos needs a change'),
        };

        if ($this->rejectedPhotos > 0) {
            $message->line($this->rejectedPhotos === 1
                ? 'We could not accept one of your photos. Other members do not see it.'
                : "We could not accept {$this->rejectedPhotos} of your photos. Other members do not see them.");
        }

        if (filled($this->reason)) {
            $message->line("Note from our team: {$this->reason}");
        }

        return $this->decision === ProfileStatus::Rejected || $this->rejectedPhotos > 0
            ? $message->action('Update my profile', route('my-profile.edit'))
            : $message->action('Open my dashboard', route('dashboard'));
    }
}
