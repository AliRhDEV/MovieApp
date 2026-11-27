<?php

namespace App\Notifications;

use App\Models\MovieNightParticipant;
use Illuminate\Notifications\Notification;

/** "X is going to / can't make Night" for the host — stored in the notifications table (S3-18 FR-2). */
class MovieNightResponse extends Notification
{
    public function __construct(private MovieNightParticipant $participant) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $night = $this->participant->movieNight;
        $responder = $this->participant->user;

        return [
            'kind' => 'movie_night_response',
            'actor_id' => $responder?->id,
            'actor_name' => $responder?->name,
            'night_id' => $night->id,
            'night_title' => $night->title,
            'response' => $this->participant->response,
            'url' => route('movie-nights.show', $night, false),
        ];
    }
}
