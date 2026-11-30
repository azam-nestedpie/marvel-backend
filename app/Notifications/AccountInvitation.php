<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email with a one-time link to create an account. Sent synchronously so the
 * inviter gets immediate feedback if delivery fails.
 */
class AccountInvitation extends Notification
{
    use Queueable;

    public function __construct(
        public Invitation $invitation,
        public string $url,
        public string $roleLabel,
        public ?string $inviterName,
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
        $hours = (int) round(now()->diffInHours($this->invitation->expires_at, absolute: true));

        return (new MailMessage)
            ->subject('You are invited to '.config('app.name'))
            ->greeting('Hello!')
            ->line(($this->inviterName ? "{$this->inviterName} has" : 'You have been').' invited you to join '.config('app.name')." as **{$this->roleLabel}**.")
            ->action('Accept invitation', $this->url)
            ->line("This link can be used once and expires in {$hours} hours.")
            ->line('You will choose your own password. For your security, you will be asked to set up two-factor authentication if your role requires it.')
            ->line('If you were not expecting this invitation, you can ignore this email.');
    }
}
