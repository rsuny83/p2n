<?php

namespace App\Notifications;

use App\Http\Controllers\Auth\WelcomeController;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Lets somebody who joined on paper choose a password.
 */
class PaperRegistrationEntered extends Notification
{
    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mosque = $notifiable->mosquePartner?->name;

        return (new MailMessage)
            ->subject('Your account is ready')
            ->greeting("Assalamu alaikum {$notifiable->name},")
            ->line($mosque === null
                ? 'We received your registration form and made your account.'
                : "We received your registration form from {$mosque} and made your account.")
            ->line('Choose a password to open it. There you can add photos, check your answers and see who fits with you.')
            ->action('Choose my password', WelcomeController::urlFor($notifiable))
            ->line('The button works for '.WelcomeController::DaysOpen.' days. After that, use "Forgot password" on the login page.')
            ->line('Did you not fill in a form? Please tell us at '.route('contact').', and we remove the account.');
    }
}
