<?php

namespace App\Notifications;

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Something that happened: always behind the bell, and by email unless that is switched off.
 */
abstract class SiteNotification extends Notification
{
    public bool $sendsEmail = true;

    /**
     * What the bell shows. "about" is the id of another member it tells about.
     *
     * @return array{icon: string, title: string, url: string, about?: int}
     */
    abstract protected function notice(object $notifiable): array;

    public function emailOnlyIf(bool $isWanted): static
    {
        $this->sendsEmail = $isWanted;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return match (true) {
            // Only an address, so there is no bell.
            $notifiable instanceof AnonymousNotifiable => ['mail'],
            $this->sendsEmail => ['database', 'mail'],
            default => ['database'],
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $notice = $this->notice($notifiable);

        // Without the domain, so that old notices still work after a move.
        return [...$notice, 'url' => Str::start(Str::after($notice['url'], url('/')), '/')];
    }
}
