<?php

namespace App\Notifications;

use App\Notifications\Channels\AudienceDatabaseChannel;
use Illuminate\Notifications\Notification;

class CustomerInAppNotification extends Notification
{
    public string $audience = 'customer';

    public function __construct(
        public string $title,
        public string $message,
        public ?string $link = null,
        public string $type = 'info',
        public ?array $extra = null,
        public ?string $dedupeKey = null
    ) {}

    public function via(object $notifiable): array
    {
        return [AudienceDatabaseChannel::class];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'link' => $this->link,
            'type' => $this->type,
            'extra' => $this->extra,
            'dedupe_key' => $this->dedupeKey,
            'timestamp' => now()->toISOString(),
        ];
    }
}
