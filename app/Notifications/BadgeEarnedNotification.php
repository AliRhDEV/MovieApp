<?php

namespace App\Notifications;

use App\Models\Badge;
use Illuminate\Notifications\Notification;

class BadgeEarnedNotification extends Notification
{
    public function __construct(private Badge $badge)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'badge_earned',
            'badge_key' => $this->badge->key,
            'message' => "You earned the {$this->badge->name} badge!",
        ];
    }
}
