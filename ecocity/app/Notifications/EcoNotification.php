<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Внутреннее уведомление. Пишется синхронно, поэтому откатывается вместе с транзакцией. */
class EcoNotification extends Notification
{
    public function __construct(private string $message, private ?string $url = null) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['message' => $this->message, 'url' => $this->url];
    }
}
