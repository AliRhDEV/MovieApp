<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/** "X followed you" — stored in the notifications table (S2-38). */
class NewFollowerNotification extends Notification
{
    public function __construct(private User $follower)
    {
    }

    /** Saved in the database only; shown on the Notifications page and the bell. */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** What is saved in the notification's "data" column. */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'new_follower',
            'actor_id' => $this->follower->id,
            'actor_name' => $this->follower->name,
        ];
    }
}
