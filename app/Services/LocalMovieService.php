<?php

namespace App\Services;

use App\Exceptions\TmdbMovieNotFoundException;
use App\Models\Genre;
use App\Models\Movie;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;

class LocalMovieService
{
    public function __construct(private MovieApiService $movieApi) {}

    /**
     * Return the local movie for a TMDB id.
     * TMDB is only called the first time; after that the saved row is reused.
     */
    public function findOrCreate(int $tmdbId): Movie
    {
        if ($tmdbId <= 0) {
            throw TmdbMovieNotFoundException::forId($tmdbId);
        }

        // 1. Already saved? Return it without calling TMDB.
        $existing = Movie::where('tmdb_id', $tmdbId)->first();

        if ($existing) {
            return $existing;
        }

        // 2. Not saved yet: fetch it from TMDB.
        try {
            $data = $this->movieApi->inLocale('en')->getMovieDetails($tmdbId);
        } catch (RequestException $e) {
            if ($e->response->status() === 404) {
                throw TmdbMovieNotFoundException::forId($tmdbId);
            }

            throw $e;
        }

        // 3. Save the movie and its genres together, or nothing at all.
        return DB::transaction(function () use ($tmdbId, $data) {
            $movie = Movie::firstOrCreate(
                ['tmdb_id' => $tmdbId],
                $this->movieAttributes($data)
            );

            $this->syncGenres($movie, $data['genres'] ?? []);

            return $movie;
        });
    }

    /** Map the TMDB response to our movies table columns. */
    private function movieAttributes(array $data): array
    {
        return [
            'title' => $data['title'] ?? 'Untitled',
            'overview' => ! empty($data['overview']) ? $data['overview'] : null,
            'release_date' => ! empty($data['release_date']) ? $data['release_date'] : null,
            'runtime' => ! empty($data['runtime']) ? $data['runtime'] : null,
            'poster_path' => $data['poster_path'] ?? null,
            'backdrop_path' => $data['backdrop_path'] ?? null,
            'original_language' => $data['original_language'] ?? null,
            'tmdb_vote_average' => $data['vote_average'] ?? null,
            'tmdb_vote_count' => $data['vote_count'] ?? null,
            'tmdb_popularity' => $data['popularity'] ?? null,
        ];
    }

    /** Save the movie's genres, creating any genre we don't have yet. */
    private function syncGenres(Movie $movie, array $genres): void
    {
        $genreIds = [];

        foreach ($genres as $genre) {
            if (! isset($genre['id'], $genre['name'])) {
                continue;
            }

            $genreIds[] = Genre::firstOrCreate(
                ['tmdb_id' => $genre['id']],
                ['name' => $genre['name']]
            )->id;
        }

        $movie->genres()->syncWithoutDetaching($genreIds);
    }
}
