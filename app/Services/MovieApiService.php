<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class MovieApiService
{
    /** Search movie titles. */
    public function searchMovies(string $title): array
    {
        return $this->get('search/movie', [
            'query' => $title,
            'include_adult' => 'false',
        ]);
    }

    /** Find movies using several filters together. */
    public function discoverMovies(array $filters = []): array
    {
        $parameters = [
            'sort_by' => $filters['sort'] ?? 'popularity.desc',
            'include_adult' => 'false',
        ];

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

    /** Fetch details and cast in a single TMDB request. */
    public function getMovieDetails(int $id): array
    {
        return $this->get('movie/' . $id, [
            'append_to_response' => 'credits',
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
