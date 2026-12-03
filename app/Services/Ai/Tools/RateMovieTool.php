<?php

namespace App\Services\Ai\Tools;

use App\Http\Requests\SaveReviewRequest;
use App\Models\Review;
use App\Models\User;
use App\Services\Ai\ToolDefinition;

/** «Rate Dune 4 stars» (final defense). Same rules as ReviewController: rating 1–5, ReviewPolicy. */
final class RateMovieTool implements AssistantTool
{
    use ChecksLikeTheWebsite;

    public function __construct(private readonly MovieResolver $movies) {}

    public function name(): string
    {
        return 'rate_movie';
    }

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            $this->name(),
            'Give ONE movie a star rating from the member. Use "pick" for a movie on the screen, otherwise "title".',
            [
                'type' => 'object',
                'properties' => MovieResolver::schema() + [
                    'stars' => ['type' => 'integer', 'description' => 'The rating the member said, from 1 to 5.'],
                ],
                'required' => ['stars'],
            ],
        );
    }

    public function prepare(User $user, array $arguments, ToolContext $context): PreparedAction
    {
        $movie = $this->movies->resolve($arguments, $context);
        $stars = $this->stars($arguments['stars'] ?? null);
        $review = $this->existingReview($user, $movie['tmdb_id']);
        $label = MovieResolver::label($movie);

        if ($review === null) {
            $summary = __('Rate ":title" :stars out of 5?', ['title' => $label, 'stars' => $stars]);
        } else {
            $this->allow($user, 'update', $review);

            if ((int) $review->rating === $stars) {
                throw new ToolRejectedException(__('You already rated ":title" :stars out of 5.', ['title' => $movie['title'], 'stars' => $stars]));
            }

            $summary = __('Change your rating of ":title" from :old to :new out of 5?', [
                'title' => $label, 'old' => (int) $review->rating, 'new' => $stars,
            ]);
        }

        return new PreparedAction($summary, ['movie' => $movie, 'stars' => $stars], ['movies' => [$movie]]);
    }

    public function execute(User $user, array $arguments): ActionResult
    {
        $stars = $this->stars($arguments['stars'] ?? null);
        $movie = $this->movies->local((int) ($arguments['movie']['tmdb_id'] ?? 0));
        $done = new ActionResult(
            __('You rated ":title" :stars out of 5.', ['title' => $movie->title, 'stars' => $stars]),
            route('movies.show', $movie->tmdb_id),
        );

        $review = $user->reviews()->where('movie_id', $movie->id)->first();

        if ($review === null) {
            // firstOrCreate keeps the unique member/movie pair safe if two confirms race.
            $review = $user->reviews()->firstOrCreate(
                ['movie_id' => $movie->id],
                ['rating' => $stars, 'body' => null, 'has_spoilers' => false],
            );

            if ($review->wasRecentlyCreated) {
                return $done;
            }
        }

        // An existing review: only its author may change it, and only the stars change.
        $this->allow($user, 'update', $review);
        $review->update(['rating' => $stars]);

        return $done;
    }

    private function stars(mixed $value): int
    {
        $rules = (new SaveReviewRequest)->rules();

        return (int) $this->check(['rating' => $value], ['rating' => $rules['rating']])['rating'];
    }

    private function existingReview(User $user, int $tmdbId): ?Review
    {
        return $user->reviews()->whereHas('movie', fn ($query) => $query->where('tmdb_id', $tmdbId))->first();
    }
}
