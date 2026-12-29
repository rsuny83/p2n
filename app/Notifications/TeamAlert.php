<?php

namespace App\Notifications;

use App\Models\Profile;
use App\Models\Report;
use App\Models\User;
use App\Settings\SiteSettings;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells the team that something waits for it. Emails carry no private answers, only where to look.
 */
class TeamAlert extends SiteNotification
{
    private function __construct(public string $permission, public string $icon, public string $subject, public string $line, public string $button, public string $url, public User $about) {}

    public static function profileWaiting(Profile $profile): self
    {
        return new self('review profiles', 'review', "{$profile->user->name} waits for a review", 'A profile has new answers or pictures. Other members see them after your decision.', 'Open the review', route('admin.reviews.show', $profile), $profile->user);
    }

    public static function reportReceived(Report $report): self
    {
        return new self('manage reports', 'report', "New report about {$report->reported->name}", 'A member has reported somebody. Reason: '.config("profile.report_reasons.{$report->reason}", $report->reason).'.', 'Open the reports', route('admin.reports.index'), $report->reported);
    }

    public static function membershipStarted(User $member, string $plan): self
    {
        return new self('manage membership plan', 'membership', "{$member->name} has become a full member", "Somebody has paid for a membership ({$plan}).", 'Open the memberships', route('admin.memberships.index'), $member);
    }

    /**
     * To everybody in the team who may deal with it, except the person who just did it.
     */
    public function send(): void
    {
        $this->emailOnlyIf(app(SiteSettings::class)->email_team);

        User::whereHas('roles', fn ($roles) => $roles
            ->where('name', 'super-admin')
            ->orWhereHas('permissions', fn ($permissions) => $permissions->where('name', $this->permission)))
            ->whereKeyNot(auth()->id() ?? 0)
            ->get()
            ->each(fn (User $colleague) => $colleague->notifyLater(clone $this));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject)
            ->greeting("Assalamu alaikum {$notifiable->firstName()},")
            ->line($this->line)
            ->action($this->button, $this->url)
            ->line('The super admin can switch these emails off under Site rules.');
    }

    protected function notice(object $notifiable): array
    {
        return ['icon' => $this->icon, 'title' => $this->subject, 'url' => $this->url, 'about' => $this->about->id];
    }
}
