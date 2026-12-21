<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class GenericChannelNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $eventKey,
        public array $data = [],
    ) {
    }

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
        // Text shown in the admin bell: the event's label, plus who it is about.
        $label = \App\Models\NotificationEvent::where('event_key', $this->eventKey)->value('label')
            ?: \Illuminate\Support\Str::headline($this->eventKey);
        $about = $this->data['name'] ?? null;

        return [
            'event_key' => $this->eventKey,
            'message' => $about ? "{$label}: {$about}" : $label,
            'data' => $this->data,
        ];
    }
}
