<?php

namespace App\Notifications;

use App\Notifications\Concerns\GreetsRecipient;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SecurityAlertNotification extends Notification implements ShouldQueue
{
    use GreetsRecipient, Queueable, RespectsNotificationPreferences;

    public function __construct(
        public readonly string $headline,
        public readonly string $summary,
        public readonly ?string $ipAddress = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->resolveChannels($notifiable, 'security', transactional: true);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'security',
            'type' => 'security_alert',
            'title' => $this->headline,
            'message' => $this->summary,
            'ip_address' => $this->ipAddress,
            'url' => route('security.edit'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Security Alert: '.$this->headline)
            ->greeting($this->greetingFor($notifiable))
            ->line($this->summary);

        if ($this->ipAddress) {
            $mail->line('IP Address: '.$this->ipAddress);
        }

        return $mail
            ->line('If you did not make this change, review your security settings and change your password immediately.')
            ->action('Review Security Settings', route('security.edit'));
    }
}
