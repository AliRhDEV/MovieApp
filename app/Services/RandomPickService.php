<?php

namespace App\Services;

use App\Models\Movie;
use App\Models\MovieList;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Picks one random movie from a member's watchlist or a list, optionally
 * filtered by genre and maximum runtime (S3-38).
 */
class RandomPickService
{
    /**
     * @param  array{genre: ?int, max_runtime: ?int, rewatch: bool, exclude: ?int}  $filters
     */
    public function pick(User $user, ?MovieList $list, array $filters): ?Movie
    {
        // NFR-1: a count to know whether anything matches, then the pick itself. Never more.
        if ($this->filtered($user, $list, $filters)->count() === 0) {
            return null;
        }

        return $this->filtered($user, $list, $filters)->inRandomOrder()->first();
    }

    /**
     * @param  array{genre: ?int, max_runtime: ?int, rewatch: bool, exclude: ?int}  $filters
     */
    private function filtered(User $user, ?MovieList $list, array $filters): BelongsToMany
    {
        $source = $list !== null ? $list->movies() : $user->watchlistMovies();

        return $source
            ->when($filters['genre'] ?? null, fn ($query, $genre) => $query->whereHas(
                'genres', fn ($genres) => $genres->where('genres.tmdb_id', $genre)
            ))
            // BR-2: an unknown runtime (null) only matches when no max_runtime is given;
            // "<=" against a NULL column is false in SQL, which already excludes it here.
            ->when($filters['max_runtime'] ?? null, fn ($query, $max) => $query->where('movies.runtime', '<=', $max))
            ->when(! ($filters['rewatch'] ?? false), fn ($query) => $query->whereNotIn(
                'movies.id', $user->watchHistory()->select('movie_id')
            ))
            ->when($filters['exclude'] ?? null, fn ($query, $exclude) => $query->where('movies.id', '<>', $exclude));
    }
}
