<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class AdminOperationalNotification extends Notification
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public readonly string $category,
        public readonly string $event,
        public readonly string $title,
        public readonly string $message,
        public readonly string $severity,
        public readonly string $url,
        public readonly array $details = [],
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => $this->category,
            'event' => $this->event,
            'title' => $this->title,
            'message' => $this->message,
            'severity' => $this->severity,
            'url' => $this->url,
            'details' => $this->details,
        ];
    }
}
