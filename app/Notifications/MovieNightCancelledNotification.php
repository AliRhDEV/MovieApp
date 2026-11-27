<?php

namespace App\Notifications;

use App\Models\MovieNight;
use App\Models\User;
use Illuminate\Notifications\Notification;

/** "Night was cancelled by X" — stored in the notifications table (S3-18 FR-5). */
class MovieNightCancelledNotification extends Notification
{
    public function __construct(private MovieNight $night, private User $cancelledBy) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'movie_night_cancelled',
            'actor_id' => $this->cancelledBy->id,
            'actor_name' => $this->cancelledBy->name,
            'night_id' => $this->night->id,
            'night_title' => $this->night->title,
            'url' => route('movie-nights.show', $this->night, false),
        ];
    }
}
