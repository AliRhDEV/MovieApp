<?php

namespace Database\Seeders\Showcase;

use App\Models\Review;
use App\Models\ReviewLike;
use App\Models\User;
use App\Models\WatchHistory;
use App\Models\WatchlistItem;
use App\Notifications\ReviewLikedNotification;
use App\Services\SentimentAnalyzer;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Random\Randomizer;

/**
 * What members watched, rated and want to watch: watch history, written and rating-only
 * reviews, likes on reviews and watchlists. Members mostly watch movies from their
 * favourite genres, and nothing happens before the day they joined.
 */
class ActivitySeeder extends ShowcaseStep
{
    /** Short texts for some of the reviews that are not written out in data/reviews.php. */
    private const SHORT_REVIEWS = [
        5 => ['An all-time favourite.', 'Perfect. Nothing to add.', 'Rewatched it and loved it even more.', 'A masterpiece, simply.'],
        4 => ['Really good, would watch again.', 'Great film, a bit long in places.', 'Solid and very well made.', 'Better than I expected.'],
        3 => ['Fine, but I expected more.', 'Good moments, slow middle.', 'Watchable once.', 'Not bad, not great.'],
        2 => ['Not for me.', 'Too long and a bit boring.', 'I did not connect with it.'],
        1 => ['Could not finish it.', 'Really not my kind of film.'],
    ];

    private SentimentAnalyzer $sentiment;

    public function run(): void
    {
        $this->sentiment = app(SentimentAnalyzer::class);
        $members = $this->members();
        $movies = $this->movies();
        $written = collect($this->data('reviews'))->groupBy(0);

        foreach ($this->data('users') as $key => $profile) {
            $user = $members[$key];
            $random = $this->random('activity-'.$key);
            $reviews = $written->get($key, collect());

            $watched = $this->pickWatched($profile, $reviews->pluck(1)->all(), $random);
            $this->seedHistoryAndReviews($user, $profile, $watched, $reviews, $movies, $random, $members['rita']);
            $this->seedWatchlist($user, $profile, $watched, $movies, $random);
        }

        $this->seedLikes($members);
    }

    /**
     * The TMDB ids a member watched: the movies they wrote about first, then their
     * favourite genres, then anything else.
     *
     * @return array<int, int>
     */
    private function pickWatched(array $profile, array $mustHave, Randomizer $random): array
    {
        $catalog = $this->data('movies');
        $favourite = fn (int $tmdbId) => array_intersect($catalog[$tmdbId]['genres'], $profile['genres']) !== [];

        $others = array_diff(array_keys($catalog), $mustHave);
        $preferred = $random->shuffleArray(array_values(array_filter($others, $favourite)));
        $rest = $random->shuffleArray(array_values(array_diff($others, $preferred)));

        $count = max($profile['watched'], count($mustHave));

        return array_slice(array_values(array_unique([...$mustHave, ...$preferred, ...$rest])), 0, $count);
    }

    private function seedHistoryAndReviews(User $user, array $profile, array $watched, Collection $reviews, Collection $movies, Randomizer $random, User $admin): void
    {
        // Seeded on an earlier run: leave this member's history and reviews as they are.
        if ($watched === [] || $user->watchHistory()->exists()) {
            return;
        }

        $catalog = $this->data('movies');
        $writtenFor = $reviews->keyBy(1);
        $start = $user->created_at->copy()->addDay();
        $span = max(60, (int) $start->diffInMinutes(now()->subHours(2)));

        // One date per movie, in random order, so written reviews are spread over the months too.
        $dates = collect(range(1, count($watched)))
            ->map(fn () => $start->copy()->addMinutes($random->getInt(0, $span)))
            ->all();

        foreach ($random->shuffleArray($watched) as $index => $tmdbId) {
            $movie = $movies[$tmdbId];
            // Evenings, mostly. Tonight's evening has not happened yet, so that becomes yesterday's.
            $watchedAt = $dates[$index]->setTime($random->getInt(18, 23), [0, 15, 30, 45][$random->getInt(0, 3)]);
            if ($watchedAt->gt(now()->subHours(3))) {
                $watchedAt->subDay();
            }

            if (WatchHistory::where('user_id', $user->id)->where('movie_id', $movie->id)->exists()) {
                continue; // already seeded on an earlier run
            }

            WatchHistory::forceCreate([
                'user_id' => $user->id, 'movie_id' => $movie->id, 'watched_at' => $watchedAt,
                'created_at' => $watchedAt, 'updated_at' => $watchedAt,
            ]);

            $text = $writtenFor->get($tmdbId);

            // Favourite movies are sometimes watched again a few weeks later.
            if ($text && $text[2] === 5 && $random->getInt(1, 3) === 1) {
                $again = $watchedAt->copy()->addDays($random->getInt(10, 60));
                if ($again->lt(now())) {
                    WatchHistory::forceCreate([
                        'user_id' => $user->id, 'movie_id' => $movie->id, 'watched_at' => $again,
                        'created_at' => $again, 'updated_at' => $again,
                    ]);
                }
            }

            if ($text) {
                [, , $rating, $body, $spoilers] = $text;
            } elseif ($random->getInt(1, 100) <= 40) {
                $rating = $this->ratingFor($catalog[$tmdbId], $profile, $random);
                $body = $random->getInt(1, 100) <= 45
                    ? $random->shuffleArray(self::SHORT_REVIEWS[$rating])[0]
                    : null;
                $spoilers = false;
            } else {
                continue;
            }

            if (Review::where('user_id', $user->id)->where('movie_id', $movie->id)->exists()) {
                continue;
            }

            // Written between the end credits and the next day, never in the future.
            $reviewedAt = $this->between(
                $watchedAt->copy()->addMinutes(30),
                $watchedAt->copy()->addHours(26)->min(now()->subMinutes(10)),
                $random,
            );
            $hidden = $user->is_blocked; // the spammer's review was hidden by the admin

            Review::forceCreate([
                'user_id' => $user->id,
                'movie_id' => $movie->id,
                'rating' => $rating,
                'body' => $body,
                'has_spoilers' => $spoilers,
                'sentiment' => $body === null ? null : $this->sentiment->analyze($body, $rating),
                'is_hidden' => $hidden,
                'moderation_status' => $hidden ? 'hidden' : 'visible',
                'moderated_by' => $hidden ? $admin->id : null,
                'moderated_at' => $hidden ? $reviewedAt->copy()->addHours(5) : null,
                'created_at' => $reviewedAt,
                'updated_at' => $reviewedAt,
            ]);
        }
    }

    /** A believable rating: the TMDB score on a five-star scale, a little higher for favourite genres. */
    private function ratingFor(array $movie, array $profile, Randomizer $random): int
    {
        $rating = (int) round($movie['vote_average'] / 2);

        if (array_intersect($movie['genres'], $profile['genres']) !== [] && $random->getInt(1, 2) === 1) {
            $rating++;
        }

        if ($random->getInt(1, 100) <= 15) {
            $rating--;
        }

        return max(1, min(5, $rating));
    }

    /** Movies the member has not watched yet, mostly from their favourite genres. */
    private function seedWatchlist(User $user, array $profile, array $watched, Collection $movies, Randomizer $random): void
    {
        if ($user->is_blocked || $user->watchlistItems()->exists()) {
            return;
        }

        $catalog = $this->data('movies');
        $size = match (true) {
            ($profile['private'] ?? false) => 15,      // the member with the enormous watchlist
            ($profile['new_member'] ?? false) => 3,    // just added a few after signing up
            default => $random->getInt(4, 10),
        };

        $candidates = array_diff(array_keys($catalog), $watched);
        $favourite = fn (int $tmdbId) => array_intersect($catalog[$tmdbId]['genres'], $profile['genres']) !== [];
        $ordered = [
            ...$random->shuffleArray(array_values(array_filter($candidates, $favourite))),
            ...$random->shuffleArray(array_values(array_filter($candidates, fn ($id) => ! $favourite($id)))),
        ];

        foreach (array_slice($ordered, 0, $size) as $tmdbId) {
            $addedAt = $this->between($user->created_at, now()->subHour(), $random);
            $row = ['user_id' => $user->id, 'movie_id' => $movies[$tmdbId]->id];

            if (! WatchlistItem::where($row)->exists()) {
                WatchlistItem::forceCreate($row + ['created_at' => $addedAt, 'updated_at' => $addedAt]);
            }
        }
    }

    /**
     * Followers like the written reviews of the people they follow, more often when the
     * review is long or enthusiastic. Recent likes also appear in the author's bell.
     */
    private function seedLikes(Collection $members): void
    {
        $random = $this->random('likes');
        $memberIds = $members->pluck('id');

        $reviews = Review::with(['user.followers', 'movie'])
            ->whereIn('user_id', $memberIds)
            ->where('is_hidden', false)
            ->whereNotNull('body')
            ->orderBy('id')
            ->get();

        foreach ($reviews as $review) {
            $chance = 20 + ($review->rating >= 4 ? 10 : 0) + (mb_strlen($review->body) > 120 ? 20 : 0);

            $likers = $review->user->followers
                ->filter(fn (User $follower) => ! $follower->is_blocked && $memberIds->contains($follower->id));

            foreach ($likers as $liker) {
                if ($random->getInt(1, 100) > $chance) {
                    continue;
                }

                $likedAt = $this->between($review->created_at->max($liker->created_at), now()->subMinutes(10), $random);

                $row = ['user_id' => $liker->id, 'review_id' => $review->id];

                if (ReviewLike::where($row)->exists()) {
                    continue;
                }

                ReviewLike::forceCreate($row + ['created_at' => $likedAt, 'updated_at' => $likedAt]);

                if ($likedAt->gt(now()->subDays(14))) {
                    $this->notifyAt($review->user, new ReviewLikedNotification($liker, $review), $likedAt, $likedAt->lt(now()->subDays(3)));
                }
            }
        }
    }

    /** A random moment from $from to $to (or $to itself when the range is empty). */
    private function between(CarbonInterface $from, CarbonInterface $to, Randomizer $random): CarbonInterface
    {
        if ($from->gte($to)) {
            return $to->copy();
        }

        $minutes = max(1, (int) $from->diffInMinutes($to));

        return $from->copy()->addMinutes($random->getInt(0, $minutes))->min($to);
    }
}
