<?php

namespace App\Notifications;

use App\Models\MovieNight;
use Illuminate\Notifications\Notification;

/** "Night: you are watching Movie" — stored in the notifications table (S3-18 FR-4). */
class MovieNightConfirmedNotification extends Notification
{
    public function __construct(private MovieNight $night) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'movie_night_confirmed',
            'actor_id' => $this->night->host_user_id,
            'actor_name' => $this->night->host?->name,
            'night_id' => $this->night->id,
            'night_title' => $this->night->title,
            'movie_title' => $this->night->selectedMovie?->title,
            'url' => route('movie-nights.show', $this->night, false),
        ];
    }
}
