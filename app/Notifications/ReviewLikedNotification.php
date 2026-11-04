<?php

namespace App\Notifications;

use App\Models\Review;
use App\Models\User;
use Illuminate\Notifications\Notification;

/** "X liked your review of Movie" — stored in the notifications table (S2-38). */
class ReviewLikedNotification extends Notification
{
    public function __construct(private User $liker, private Review $review)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $movie = $this->review->movie;

        return [
            'kind' => 'review_liked',
            'actor_id' => $this->liker->id,
            'actor_name' => $this->liker->name,
            'review_id' => $this->review->id,
            'movie_title' => $movie?->title,
            'movie_tmdb_id' => $movie?->tmdb_id,
        ];
    }
}
