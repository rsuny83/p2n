<?php

namespace App\Notifications;

use App\Models\Subscription;
use App\Services\Memberships;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells a member what happens to the paid membership. About money, so these emails cannot be switched off.
 */
class MembershipNews extends SiteNotification
{
    /**
     * @param  list<string>  $lines
     */
    private function __construct(public string $subject, public array $lines, public string $button = 'Open my membership') {}

    public static function started(Subscription $subscription): self
    {
        return new self('Your membership is open', [
            'Your payment has arrived, alhamdulillah. You can now write first, see all your matches and use every filter.',
            self::renewal($subscription),
        ]);
    }

    public static function renewsSoon(Subscription $subscription): self
    {
        return new self("Your membership renews on {$subscription->renews_at->format('j F')}", [
            self::renewal($subscription),
            'You do not need to do anything if you want to continue.',
        ]);
    }

    public static function paymentFailed(): self
    {
        return new self('We could not take your payment', [
            'The payment for your membership did not work. Please check your card, so that your membership stays open.',
        ], 'Check my card');
    }

    public static function cancelled(Subscription $subscription): self
    {
        return new self('Your membership is cancelled', [
            "We take no more payments. Everything stays open until {$subscription->ends_at->format('j F Y')}.",
            'Did you change your mind? You can continue in your account until that day.',
        ]);
    }

    public static function ended(): self
    {
        return new self('Your membership has ended', [
            'Your profile, your interests and your messages are still there, and you can answer people who write to you.',
            'You can become a full member again at any time.',
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->subject($this->subject)->greeting("Assalamu alaikum {$notifiable->firstName()},");

        foreach (array_filter($this->lines) as $line) {
            $message->line($line);
        }

        return $message->action($this->button, route('membership.show'));
    }

    protected function notice(object $notifiable): array
    {
        return ['icon' => 'membership', 'title' => $this->subject, 'url' => route('membership.show')];
    }

    private static function renewal(Subscription $subscription): string
    {
        return $subscription->renews_at === null || $subscription->amount === null || $subscription->plan === null
            ? 'It renews until you cancel. You can cancel at any time in your account.'
            : 'It renews on '.$subscription->renews_at->format('j F Y').' at '.Memberships::pounds($subscription->amount)." every {$subscription->plan->period()}, until you cancel. You can cancel at any time in your account.";
    }
}
