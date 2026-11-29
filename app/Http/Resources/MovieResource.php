<?php

namespace App\Http\Resources;

use App\Models\Movie;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A movie (S4-06 FR-4), from a saved Movie row or from a TMDB search/details answer.
 * Both give the same keys; details add overview, runtime and genres.
 */
class MovieResource extends JsonResource
{
    private const POSTER_BASE = 'https://image.tmdb.org/t/p/w342';

    public function toArray(Request $request): array
    {
        $movie = $this->resource instanceof Movie ? $this->fromModel($this->resource) : $this->fromTmdb((array) $this->resource);

        $movie['posterUrl'] = $movie['posterPath'] ? self::POSTER_BASE.$movie['posterPath'] : null;

        return $movie;
    }

    private function fromModel(Movie $movie): array
    {
        return [
            'tmdbId' => $movie->tmdb_id,
            'title' => $movie->title,
            'releaseDate' => $movie->release_date?->toDateString(),
            'posterPath' => $movie->poster_path,
            'voteAverage' => $movie->tmdb_vote_average !== null ? (float) $movie->tmdb_vote_average : null,
        ];
    }

    private function fromTmdb(array $movie): array
    {
        $data = [
            'tmdbId' => (int) ($movie['id'] ?? 0),
            'title' => $movie['title'] ?? null,
            'releaseDate' => ($movie['release_date'] ?? '') !== '' ? $movie['release_date'] : null,
            'posterPath' => $movie['poster_path'] ?? null,
            'voteAverage' => isset($movie['vote_average']) ? round((float) $movie['vote_average'], 1) : null,
        ];

        // Only the details endpoint sends these.
        if (array_key_exists('runtime', $movie) || array_key_exists('genres', $movie)) {
            $data += [
                'overview' => $movie['overview'] ?? null,
                'runtime' => isset($movie['runtime']) ? (int) $movie['runtime'] : null,
                'genres' => array_values(array_map(fn (array $genre) => $genre['name'] ?? '', $movie['genres'] ?? [])),
                'url' => route('movies.show', (int) ($movie['id'] ?? 0)),
            ];
        } else {
            $data['overview'] = $movie['overview'] ?? null;
        }

        return $data;
    }
}
