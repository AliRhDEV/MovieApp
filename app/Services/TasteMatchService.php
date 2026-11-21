<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TasteMatchService
{
    /**
     * The cached result contains only shared movie details; the other member's
     * private watch history is used for the score and never exposed to the view.
     */
    public function between(User $viewer, User $member): array
    {
        $first = min($viewer->id, $member->id);
        $second = max($viewer->id, $member->id);

        return Cache::remember("taste:{$first}:{$second}", now()->addMinutes(30), function () use ($first, $second): array {
            $reviews = DB::table('reviews as a')
                ->join('reviews as b', 'a.movie_id', '=', 'b.movie_id')
                ->join('movies', 'movies.id', '=', 'a.movie_id')
                ->where('a.user_id', $first)
                ->where('b.user_id', $second)
                ->where('a.is_hidden', false)
                ->where('b.is_hidden', false)
                ->orderBy('movies.title')
                ->orderBy('movies.id')
                ->select('movies.id', 'movies.tmdb_id', 'movies.title', 'a.rating as mine', 'b.rating as theirs')
                ->get();

            $genres = DB::table('user_genre_preferences')
                ->whereIn('user_id', [$first, $second])
                ->get(['user_id', 'genre_id'])
                ->groupBy('user_id');

            $watched = DB::table('watch_history')
                ->whereIn('user_id', [$first, $second])
                ->get(['user_id', 'movie_id'])
                ->groupBy('user_id');

            $ratingPairs = $reviews->map(fn ($review) => [(int) $review->mine, (int) $review->theirs])->all();
            $firstGenres = $genres->get($first, collect())->pluck('genre_id')->all();
            $secondGenres = $genres->get($second, collect())->pluck('genre_id')->all();
            $firstWatched = $watched->get($first, collect())->pluck('movie_id')->all();
            $secondWatched = $watched->get($second, collect())->pluck('movie_id')->all();

            return [
                'percent' => self::score($ratingPairs, $firstGenres, $secondGenres, $firstWatched, $secondWatched),
                'loved' => $reviews->filter(fn ($review) => $review->mine >= 4 && $review->theirs >= 4)
                    ->take(6)->map(fn ($review) => ['title' => $review->title, 'tmdb_id' => $review->tmdb_id])->values()->all(),
                'disagree' => $reviews->filter(fn ($review) => abs($review->mine - $review->theirs) >= 3)
                    ->take(3)->map(fn ($review) => ['title' => $review->title, 'tmdb_id' => $review->tmdb_id])->values()->all(),
            ];
        });
    }

    /**
     * Pure scoring function. Missing signals are skipped and the remaining
     * weights are divided by their sum so the result is always 0–100.
     */
    public static function score(
        array $ratingPairs,
        array $firstGenres,
        array $secondGenres,
        array $firstWatched,
        array $secondWatched
    ): ?int {
        $weighted = 0.0;
        $weight = 0.0;

        if (count($ratingPairs) >= 3) {
            $sum = 0.0;
            foreach ($ratingPairs as [$firstRating, $secondRating]) {
                $sum += abs($firstRating - $secondRating);
            }
            $weighted += 0.60 * (1 - $sum / (count($ratingPairs) * 4));
            $weight += 0.60;
        }

        $genreSimilarity = self::jaccard($firstGenres, $secondGenres);
        if ($genreSimilarity !== null) {
            $weighted += 0.25 * $genreSimilarity;
            $weight += 0.25;
        }

        $watchedSimilarity = self::jaccard($firstWatched, $secondWatched);
        if ($watchedSimilarity !== null) {
            $weighted += 0.15 * $watchedSimilarity;
            $weight += 0.15;
        }

        return $weight > 0 ? (int) round(100 * $weighted / $weight) : null;
    }

    private static function jaccard(array $first, array $second): ?float
    {
        $first = array_unique($first);
        $second = array_unique($second);
        $union = array_unique(array_merge($first, $second));

        if ($union === []) {
            return null;
        }

        return count(array_intersect($first, $second)) / count($union);
    }
}
