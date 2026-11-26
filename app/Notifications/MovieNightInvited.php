<?php

namespace App\Notifications;

use App\Models\MovieNightParticipant;
use Illuminate\Notifications\Notification;

/** "X invited you to Night" — stored in the notifications table (S3-18 FR-1). */
class MovieNightInvited extends Notification
{
    public function __construct(private MovieNightParticipant $participant) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $night = $this->participant->movieNight;
        $inviter = $this->participant->inviter;

        return [
            'kind' => 'movie_night_invited',
            'actor_id' => $inviter?->id,
            'actor_name' => $inviter?->name,
            'night_id' => $night->id,
            'night_title' => $night->title,
            'starts_at' => $night->starts_at?->toIso8601String(),
            'url' => route('movie-nights.show', $night, false),
        ];
    }
}
