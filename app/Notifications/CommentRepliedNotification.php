<?php

namespace App\Notifications;

use App\Models\Review;
use App\Models\ReviewComment;
use App\Models\User;
use Illuminate\Notifications\Notification;

/** "X replied to your comment on Movie" (S4-01 FR-5). Stored data: ids and raw names only (S3-31 BR-2). */
class CommentRepliedNotification extends Notification
{
    public function __construct(private User $replier, private Review $review, private ReviewComment $reply) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $movie = $this->review->movie;

        return [
            'kind' => 'comment_replied',
            'actor_id' => $this->replier->id,
            'actor_name' => $this->replier->name,
            'review_id' => $this->review->id,
            'comment_id' => $this->reply->id,
            'movie_title' => $movie?->title,
            'movie_tmdb_id' => $movie?->tmdb_id,
        ];
    }
}
