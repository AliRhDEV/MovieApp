<?php

namespace Tests\Fixtures;

use App\Services\MovieApiService;
use RuntimeException;

class FixtureMovieApiService extends MovieApiService
{
    public function searchMovies(string $title, int $page = 1, ?int $year = null): array
    {
        $movies = array_filter($this->movies(), function (array $movie) use ($title, $year): bool {
            return stripos($movie['title'], $title) !== false
                && ($year === null || (int) substr($movie['release_date'], 0, 4) === $year);
        });

        return $this->paginate(array_values($movies), $page);
    }

    public function discoverMovies(array $filters = []): array
    {
        $movies = array_filter($this->movies(), function (array $movie) use ($filters): bool {
            return (empty($filters['genre'])
                    || in_array((int) $filters['genre'], $movie['genre_ids'], true))
                && (empty($filters['year'])
                    || (int) substr($movie['release_date'], 0, 4) === (int) $filters['year'])
                && (empty($filters['language'])
                    || $movie['original_language'] === $filters['language'])
                && ($movie['vote_average'] >= (float) ($filters['rating'] ?? 0));
        });

        $movies = array_values($movies);
        $sort = $filters['sort'] ?? 'popularity.desc';

        [$field, $direction] = match ($sort) {
            'vote_average.desc' => ['vote_average', -1],
            'primary_release_date.desc' => ['release_date', -1],
            'primary_release_date.asc' => ['release_date', 1],
            default => ['popularity', -1],
        };

        usort($movies, fn (array $a, array $b): int =>
            $direction * ($a[$field] <=> $b[$field]));

        return $this->paginate($movies, (int) ($filters['page'] ?? 1));
    }

    public function upcomingMovies(int $page = 1): array
    {
        $movies = array_filter(
            $this->movies(),
            fn (array $movie): bool => $movie['release_date'] > now()->toDateString()
        );

        return $this->paginate(array_values($movies), $page);
    }

    public function getMovieDetails(int $id): array
    {
        foreach ($this->movies() as $movie) {
            if ($movie['id'] === $id) {
                return $movie;
            }
        }

        throw new RuntimeException("Missing movie fixture: {$id}");
    }

    public function getPerson(int $id): array
    {
        return $this->readJson("person-{$id}.json");
    }

    private function movies(): array
    {
        return array_map(function (array $movie): array {
            $movie['genre_ids'] = array_column($movie['genres'], 'id');

            return $movie;
        }, $this->readJson('movies.json'));
    }

    private function readJson(string $filename): array
    {
        $path = __DIR__.'/tmdb/'.$filename;

        if (! is_file($path)) {
            throw new RuntimeException("Missing TMDB fixture: {$filename}");
        }

        return json_decode(
            file_get_contents($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    private function paginate(array $movies, int $page): array
    {
        $page = max(1, $page);

        return [
            'page' => $page,
            'results' => array_slice($movies, ($page - 1) * 20, 20),
            'total_pages' => max(1, (int) ceil(count($movies) / 20)),
            'total_results' => count($movies),
        ];
    }
}