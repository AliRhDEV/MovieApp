<?php

namespace App\Observers;

use App\Events\BadgeActivityOccurred;
use App\Models\Review;
use App\Services\SentimentAnalyzer;

class ReviewObserver
{
    public function created(Review $review): void
    {
        event(new BadgeActivityOccurred($review->user_id, 'review'));
    }

    public function saving(Review $review): void
    {
        if ($review->isDirty(['body', 'rating'])) {
            $review->sentiment = app(SentimentAnalyzer::class)->analyze($review->body, (int) $review->rating);
        }
    }
}
