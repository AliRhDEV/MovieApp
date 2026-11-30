<?php

namespace App\Services;

use App\Jobs\GenerateReviewSummary;
use App\Models\Movie;
use App\Models\MovieReviewSummary;
use App\Models\Review;
use App\Services\Ai\AiGateway;
use App\Services\Ai\AiInvalidOutputException;
use App\Services\Ai\AiLimitException;
use App\Services\Ai\AiUnavailableException;
use App\Services\Ai\Prompt;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * «What members say» (S4-21 FR-6, FR-7): a short summary of a movie's reviews, made once
 * and cached in movie_review_summaries. Any change to the reviews marks it stale and queues
 * a new one; the old summary stays on the page until then.
 */
class ReviewSummaryService
{
    public function __construct(private readonly AiGateway $ai) {}

    /** The summary for the movie page, or null to hide the card (FR-6, FR-9). Never calls the model itself. */
    public function forMoviePage(Movie $movie): ?MovieReviewSummary
    {
        if (! $this->ai->isEnabled()) {
            return null;
        }

        $summary = MovieReviewSummary::where('movie_id', $movie->id)->first();

        if ($summary && ! $summary->is_stale) {
            return $summary;
        }

        if ($this->reviews($movie)->count() < (int) config('ai.summaries.min_reviews')) {
            return null;
        }

        $this->queue($movie->id);

        return $summary;
    }

    /** A review was written, edited, hidden or deleted (FR-7). */
    public function reviewsChanged(int $movieId): void
    {
        MovieReviewSummary::where('movie_id', $movieId)->update(['is_stale' => true]);

        if ($this->ai->isEnabled() && MovieReviewSummary::where('movie_id', $movieId)->exists()) {
            $this->queue($movieId);
        }
    }

    /** Make or refresh the summary. Run by the GenerateReviewSummary job. */
    public function generate(Movie $movie): void
    {
        $reviews = $this->reviews($movie);
        $summary = MovieReviewSummary::where('movie_id', $movie->id)->first();

        if ($reviews->count() < (int) config('ai.summaries.min_reviews')) {
            $summary?->delete(); // too few reviews left: no card

            return;
        }

        $hash = hash('sha256', $reviews->map(fn (Review $review) => $review->id.':'.$review->updated_at?->timestamp)->sort()->implode(','));

        if ($summary && $summary->reviews_hash === $hash) {
            $summary->update(['is_stale' => false]);

            return;
        }

        // Review texts only: no names, e-mails or other private data go to the provider (BR-2).
        $payload = $reviews->map(fn (Review $review) => [
            'rating' => $review->rating,
            'contains_spoilers' => (bool) $review->has_spoilers,
            'text' => Str::limit((string) $review->body, 600),
        ])->values()->all();

        try {
            $result = $this->ai->json(
                'review_summary',
                null,
                Prompt::render('summarise-reviews', [
                    'max_words' => (string) config('ai.summaries.max_words'),
                    'max_points' => (string) config('ai.summaries.max_points'),
                ]),
                Prompt::block('reviews', json_encode($payload, JSON_UNESCAPED_UNICODE)),
                fn (array $data) => self::validSummary($data),
            );
        } catch (AiUnavailableException|AiLimitException|AiInvalidOutputException) {
            return; // the old summary (if any) keeps showing; the next change tries again
        }

        MovieReviewSummary::updateOrCreate(['movie_id' => $movie->id], $result + [
            'review_count' => $reviews->count(),
            'reviews_hash' => $hash,
            'is_stale' => false,
        ]);
    }

    /** The model's answer, trimmed to the limits; null when there is no summary text. */
    public static function validSummary(array $data): ?array
    {
        $summary = is_string($data['summary'] ?? null) ? trim($data['summary']) : '';

        if ($summary === '') {
            return null;
        }

        $points = fn ($list) => collect(is_array($list) ? $list : [])
            ->filter(fn ($point) => is_string($point) && trim($point) !== '')
            ->map(fn (string $point) => Str::limit(trim($point), 120))
            ->take((int) config('ai.summaries.max_points'))
            ->values()->all();

        return [
            'summary' => Str::words($summary, (int) config('ai.summaries.max_words')),
            'liked' => $points($data['liked'] ?? []),
            'disliked' => $points($data['disliked'] ?? []),
        ];
    }

    /**
     * The reviews a summary may use (BR-2): visible, with text, by members with a public
     * profile who are not blocked; the 30 most liked (NFR-3).
     *
     * @return Collection<int, Review>
     */
    private function reviews(Movie $movie): Collection
    {
        return Review::query()
            ->where('movie_id', $movie->id)
            ->where('is_hidden', false)
            ->whereNotNull('body')
            ->where('body', '!=', '')
            ->whereHas('user', fn ($users) => $users->where('is_profile_public', true)->where('is_blocked', false))
            ->withCount('likes')
            ->orderByDesc('likes_count')
            ->latest()
            ->limit((int) config('ai.summaries.max_reviews'))
            ->get();
    }

    /** One job at a time per movie. Without a queue worker the job runs after the page is sent. */
    private function queue(int $movieId): void
    {
        if (! Cache::add(GenerateReviewSummary::lockKey($movieId), true, now()->addMinutes(10))) {
            return;
        }

        if (config('queue.default') === 'sync' && ! app()->runningInConsole()) {
            GenerateReviewSummary::dispatchAfterResponse($movieId);
        } else {
            GenerateReviewSummary::dispatch($movieId);
        }
    }
}
