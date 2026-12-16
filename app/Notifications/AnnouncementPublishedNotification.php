<?php

namespace App\Notifications;

use App\Models\Announcement;
use App\Notifications\Concerns\GreetsRecipient;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AnnouncementPublishedNotification extends Notification implements ShouldQueue
{
    use GreetsRecipient, Queueable, RespectsNotificationPreferences;

    public function __construct(public readonly Announcement $announcement) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        $isMandatory = $this->announcement->category === 'maintenance';
        $category = $this->announcement->category === 'promotion' ? 'promotion' : 'announcement';

        return $this->resolveChannels(
            $notifiable,
            $category,
            transactional: $isMandatory,
            includeMail: $isMandatory,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'announcement',
            'title' => $this->announcement->title,
            'announcement_id' => $this->announcement->id,
            'announcement_category' => $this->announcement->category,
            'message' => str($this->announcement->body)->limit(160)->toString(),
            'url' => route('notifications.index', ['category' => 'announcement']),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Campus Announcement: '.$this->announcement->title)
            ->greeting($this->greetingFor($notifiable))
            ->line($this->announcement->body)
            ->action('Open Notification Center', route('notifications.index'));
    }
}
