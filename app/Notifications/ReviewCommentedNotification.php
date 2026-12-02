<?php

namespace App\Notifications;

use App\Models\Review;
use App\Models\ReviewComment;
use App\Models\User;
use Illuminate\Notifications\Notification;

/** "X commented on your review of Movie" (S4-01 FR-5). Stored data: ids and raw names only (S3-31 BR-2). */
class ReviewCommentedNotification extends Notification
{
    public function __construct(private User $commenter, private Review $review, private ReviewComment $comment) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $movie = $this->review->movie;

        return [
            'kind' => 'review_commented',
            'actor_id' => $this->commenter->id,
            'actor_name' => $this->commenter->name,
            'review_id' => $this->review->id,
            'comment_id' => $this->comment->id,
            'movie_title' => $movie?->title,
            'movie_tmdb_id' => $movie?->tmdb_id,
        ];
    }
}
