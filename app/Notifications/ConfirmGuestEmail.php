<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class ConfirmGuestEmail extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirm your T-search account')
            ->line('Confirm this email address to finish creating your account.')
            ->line('**Your User Code:** ' . $notifiable->user_code)
            ->action('Confirm my email', self::link($notifiable))
            ->line('The link works for 24 hours. If you did not create this account, ignore this email.');
    }

    public static function link($account): string
    {
        return URL::temporarySignedRoute('guest.account.confirm', now()->addDay(), [
            'account' => $account->id,
            'hash' => sha1($account->email),
        ]);
    }
}
