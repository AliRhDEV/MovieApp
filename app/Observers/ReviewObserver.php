<?php

namespace App\Observers;

use App\Events\BadgeActivityOccurred;
use App\Models\Review;
use App\Services\RecommendationService;
use App\Services\ReviewSummaryService;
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

    /** A new or edited review can change "For you" (S3-17, FR-7). */
    public function saved(Review $review): void
    {
        if ($review->user) {
            RecommendationService::forgetFor($review->user);
        }

        // A new, edited or hidden review makes «What members say» out of date (S4-21 FR-7).
        if ($review->wasRecentlyCreated || $review->wasChanged(['body', 'rating', 'has_spoilers', 'is_hidden'])) {
            app(ReviewSummaryService::class)->reviewsChanged((int) $review->movie_id);
        }
    }

    /** Deleting a review can change "For you" too, e.g. a loved review no longer counts (S3-17, FR-7). */
    public function deleted(Review $review): void
    {
        if ($review->user) {
            RecommendationService::forgetFor($review->user);
        }

        app(ReviewSummaryService::class)->reviewsChanged((int) $review->movie_id);
    }
}
