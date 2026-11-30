<?php

namespace App\Jobs;

use App\Models\Movie;
use App\Services\ReviewSummaryService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/** Makes or refreshes the «What members say» summary of one movie (S4-21 FR-7). */
class GenerateReviewSummary implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly int $movieId) {}

    public static function lockKey(int $movieId): string
    {
        return 'review-summary-queued:'.$movieId;
    }

    public function handle(ReviewSummaryService $summaries): void
    {
        try {
            $movie = Movie::find($this->movieId);

            if ($movie) {
                $summaries->generate($movie);
            }
        } finally {
            Cache::forget(self::lockKey($this->movieId));
        }
    }
}
