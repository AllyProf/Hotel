<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(
        private string $token,
        private string $hotelName,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject(__('You are invited to join :hotel', ['hotel' => $this->hotelName]))
            ->greeting(__('Welcome to :hotel', ['hotel' => $this->hotelName]))
            ->line(__('Your hotel administrator has invited you to access the staff portal.'))
            ->line(__('Set a password to activate your account. This link expires for your security.'))
            ->action(__('Activate account'), $url)
            ->line(__('If you were not expecting this invitation, you can ignore this email.'));
    }
}
