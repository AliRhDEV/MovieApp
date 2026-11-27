<?php

namespace App\Notifications;

use App\Models\MovieNight;
use Illuminate\Notifications\Notification;

/** "Voting is open for Night" — stored in the notifications table (S3-18 FR-3). */
class MovieNightVotingOpened extends Notification
{
    public function __construct(private MovieNight $night) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'movie_night_voting_opened',
            'actor_id' => $this->night->host_user_id,
            'actor_name' => $this->night->host?->name,
            'night_id' => $this->night->id,
            'night_title' => $this->night->title,
            'voting_closes_at' => $this->night->voting_closes_at?->toIso8601String(),
            'url' => route('movie-nights.show', $this->night, false).'#vote',
        ];
    }
}
