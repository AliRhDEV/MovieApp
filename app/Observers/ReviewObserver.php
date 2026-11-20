<?php

namespace App\Observers;

use App\Models\Review;
use App\Services\SentimentAnalyzer;

class ReviewObserver
{
    public function saving(Review $review): void
    {
        if ($review->isDirty(['body', 'rating'])) {
            $review->sentiment = app(SentimentAnalyzer::class)->analyze($review->body, (int) $review->rating);
        }
    }
}
