<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class MovieApiService
{
    /** Minimum TMDB votes a movie needs to appear in the "Highest rated" sort. */
    public const MIN_VOTES_FOR_RATING_SORT = 200;

    /**
     * Search movie titles. TMDB's search endpoint only supports the title and the
     * release year; other filters are applied by MovieController to the results.
     */
    public function searchMovies(string $title, int $page = 1, ?int $year = null): array
    {
        $parameters = [
            'query' => $title,
            'include_adult' => 'false',
            'page' => max(1, $page),
        ];

        if ($year) {
            $parameters['primary_release_year'] = $year;
        }

        return $this->get('search/movie', $parameters);
    }

    /** Find movies using several filters together. */
    public function discoverMovies(array $filters = []): array
    {
        $sort = $filters['sort'] ?? 'popularity.desc';

        $parameters = [
            'sort_by' => $sort,
            'include_adult' => 'false',
            'page' => max(1, (int) ($filters['page'] ?? 1)),
        ];

        // "Highest rated": ignore movies with only a handful of votes.
        if ($sort === 'vote_average.desc') {
            $parameters['vote_count.gte'] = self::MIN_VOTES_FOR_RATING_SORT;
        }

        // "Newest first": do not list movies that are not released yet.
        if ($sort === 'primary_release_date.desc') {
            $parameters['primary_release_date.lte'] = now()->toDateString();
        }

        if (!empty($filters['genre'])) {
            $parameters['with_genres'] = $filters['genre'];
        }

        if (!empty($filters['year'])) {
            $parameters['primary_release_year'] = $filters['year'];
        }

        if (isset($filters['rating']) && $filters['rating'] !== '') {
            $parameters['vote_average.gte'] = $filters['rating'];
        }

        if (!empty($filters['language'])) {
            $parameters['with_original_language'] = $filters['language'];
        }

        return $this->get('discover/movie', $parameters);
    }

    /**
     * Movies releasing after today, most popular first.
     * TMDB's movie/upcoming list is mostly already-released movies, so we ask
     * discover for future release dates only; every page is then full.
     */
    public function upcomingMovies(int $page = 1): array
    {
        return $this->get('discover/movie', [
            'primary_release_date.gte' => now()->addDay()->toDateString(),
            'sort_by' => 'popularity.desc',
            'include_adult' => 'false',
            'page' => max(1, $page),
        ]);
    }

    /** Fetch details, cast, videos (trailers) and recommendations in a single TMDB request. */
    public function getMovieDetails(int $id): array
    {
        return $this->get('movie/' . $id, [
            'append_to_response' => 'credits,videos,recommendations',
        ]);
    }

    /** Fetch a person (actor, director) and their movie credits in a single TMDB request. */
    public function getPerson(int $id): array
    {
        return $this->get('person/' . $id, [
            'append_to_response' => 'movie_credits',
        ]);
    }

    /** All TMDB requests go through this method. */
    private function get(string $path, array $parameters = []): array
    {
        $token = config('services.tmdb.token');

        if (!is_string($token) || trim($token) === '') {
            throw new RuntimeException('TMDB API token is not configured.');
        }

        $baseUrl = rtrim(
            (string) config('services.tmdb.base_url', 'https://api.themoviedb.org/3'),
            '/'
        );

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(10)
            ->get($baseUrl . '/' . ltrim($path, '/'), $parameters);

        $response->throw();

        $data = $response->json();

        if (!is_array($data)) {
            throw new RuntimeException('TMDB returned an invalid response.');
        }

        return $data;
    }
}
