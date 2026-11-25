<?php

namespace App\Services;

use Illuminate\Cache\TaggableStore;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class MovieApiService
{
    /** Minimum TMDB votes a movie needs to appear in the "Highest rated" sort. */
    public const MIN_VOTES_FOR_RATING_SORT = 200;

    /** Where the list of cached keys lives when the cache store cannot tag entries (S3-40, FR-5). */
    private const CACHE_REGISTRY_KEY = 'tmdb:_registry';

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

        if (! empty($filters['genre'])) {
            $parameters['with_genres'] = $filters['genre'];
        }

        if (! empty($filters['year'])) {
            $parameters['primary_release_year'] = $filters['year'];
        }

        if (isset($filters['rating']) && $filters['rating'] !== '') {
            $parameters['vote_average.gte'] = $filters['rating'];
        }

        if (! empty($filters['language'])) {
            $parameters['with_original_language'] = $filters['language'];
        }

        return $this->get('discover/movie', $parameters);
    }

    /**
     * Movies releasing after today, most popular first.
     * TMDB's movie/upcoming list is mostly already-released movies, so we ask
     * discover for future release dates only; every page is then full.
     *
     * Shares its TMDB path with discoverMovies() but gets its own cache TTL
     * (S3-40, FR-2), via the $ttlKey override below.
     */
    public function upcomingMovies(int $page = 1): array
    {
        return $this->get('discover/movie', [
            'primary_release_date.gte' => now()->addDay()->toDateString(),
            'sort_by' => 'popularity.desc',
            'include_adult' => 'false',
            'page' => max(1, $page),
        ], ttlKey: 'upcoming');
    }

    /** Fetch details, cast, videos (trailers) and recommendations in a single TMDB request. */
    public function getMovieDetails(int $id): array
    {
        return $this->get('movie/'.$id, [
            'append_to_response' => 'credits,videos,recommendations',
        ]);
    }

    /** Fetch a person (actor, director) and their movie credits in a single TMDB request. */
    public function getPerson(int $id): array
    {
        return $this->get('person/'.$id, [
            'append_to_response' => 'movie_credits',
        ]);
    }

    /** Movies associated with any of these favourite people, most popular first (S3-17). */
    public function discoverWithPeople(array $tmdbPersonIds): array
    {
        return $this->get('discover/movie', [
            'with_people' => implode(',', $tmdbPersonIds),
            'sort_by' => 'popularity.desc',
            'include_adult' => 'false',
        ]);
    }

    /** TMDB's own "recommended if you liked this" list for one movie (S3-17). */
    public function recommendationsFor(int $tmdbId): array
    {
        return $this->get('movie/'.$tmdbId.'/recommendations', []);
    }

    /**
     * Run several TMDB GET requests at once (S3-17 "For you" gathers up to ~9 sources per
     * uncached page build; NFR-2). Each request is ['path' => ..., 'parameters' => [...]],
     * keyed so the caller can match a result back to the source that asked for it. A request
     * that errors or fails resolves to null instead of throwing, so one broken source does not
     * take the others down with it (FR-8).
     *
     * Not cached (S3-40 only covers get()): these are already a one-off burst for a single
     * page build, and each source's own single-request method is cached independently.
     *
     * @param  array<string, array{path: string, parameters?: array}>  $requests
     * @return array<string, array|null>
     */
    public function poolGet(array $requests): array
    {
        if ($requests === []) {
            return [];
        }

        $token = config('services.tmdb.token');

        if (! is_string($token) || trim($token) === '') {
            throw new RuntimeException('TMDB API token is not configured.');
        }

        $baseUrl = rtrim(
            (string) config('services.tmdb.base_url', 'https://api.themoviedb.org/3'),
            '/'
        );

        $responses = Http::pool(function (Pool $pool) use ($requests, $token, $baseUrl) {
            foreach ($requests as $key => $request) {
                $pool->as($key)
                    ->withToken($token)
                    ->acceptJson()
                    ->timeout(10)
                    ->get($baseUrl.'/'.ltrim($request['path'], '/'), $request['parameters'] ?? []);
            }
        });

        $results = [];

        foreach ($requests as $key => $request) {
            $response = $responses[$key] ?? null;

            if (! $response instanceof Response || ! $response->successful()) {
                $results[$key] = null;

                continue;
            }

            $data = $response->json();
            $results[$key] = is_array($data) ? $data : null;
        }

        return $results;
    }

    /**
     * All single-request TMDB calls go through this method. Caches successful, valid
     * JSON responses (FR-1, FR-3); on a connection failure or a 5xx, serves a 7-day
     * stale copy if one exists, otherwise the exception propagates as before (FR-4).
     */
    private function get(string $path, array $parameters = [], ?string $ttlKey = null): array
    {
        $cacheKey = $this->cacheKey($path, $parameters);
        $tmdbKey = 'tmdb:'.$cacheKey;
        $staleKey = 'stale:'.$cacheKey;

        $cached = self::cacheStore()->get($tmdbKey);

        if (is_array($cached)) {
            return $cached;
        }

        try {
            $data = $this->fetch($path, $parameters);
        } catch (ConnectionException $e) {
            return $this->staleOrRethrow($staleKey, $e);
        } catch (RequestException $e) {
            // 404 (and any other 4xx) is never cached and never served stale (FR-3, FR-4, AC-5).
            if ($e->response->status() < 500) {
                throw $e;
            }

            return $this->staleOrRethrow($staleKey, $e);
        }

        $ttl = $this->ttlFor($path, $ttlKey);

        self::cacheStore()->put($tmdbKey, $data, $ttl);
        self::cacheStore()->put($staleKey, $data, now()->addDays((int) config('movies.stale_ttl_days', 7)));
        $this->rememberKeys([$tmdbKey, $staleKey]);

        return $data;
    }

    /** The actual TMDB HTTP call: unchanged behaviour, just split out of get(). */
    private function fetch(string $path, array $parameters): array
    {
        $token = config('services.tmdb.token');

        if (! is_string($token) || trim($token) === '') {
            throw new RuntimeException('TMDB API token is not configured.');
        }

        $baseUrl = rtrim(
            (string) config('services.tmdb.base_url', 'https://api.themoviedb.org/3'),
            '/'
        );

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(10)
            ->get($baseUrl.'/'.ltrim($path, '/'), $parameters);

        $response->throw();

        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException('TMDB returned an invalid response.');
        }

        return $data;
    }

    /** FR-4: serve the stale copy (if any) and log a warning; otherwise rethrow as before. */
    private function staleOrRethrow(string $staleKey, Throwable $e): array
    {
        $stale = self::cacheStore()->get($staleKey);

        if (is_array($stale)) {
            Log::warning('TMDB unavailable, served a stale cached response.', [
                'cache_key' => $staleKey,
                'exception' => $e->getMessage(),
            ]);

            return $stale;
        }

        throw $e;
    }

    /** FR-1: path + sorted parameters (+ the app's language), so identical requests share a key. */
    private function cacheKey(string $path, array $parameters): string
    {
        $parameters['language'] = app()->getLocale();
        ksort($parameters);

        return sha1($path.'?'.http_build_query($parameters));
    }

    /** FR-2: TTL by endpoint prefix, or by an explicit override (upcomingMovies vs discoverMovies). */
    private function ttlFor(string $path, ?string $ttlKey): int
    {
        $ttls = config('movies.cache_ttl', []);

        if ($ttlKey !== null && isset($ttls[$ttlKey])) {
            return (int) $ttls[$ttlKey];
        }

        foreach ($ttls as $prefix => $ttl) {
            if (str_starts_with($path, $prefix)) {
                return (int) $ttl;
            }
        }

        return 600; // 10 minutes: a safe default for any endpoint not listed in config.
    }

    /** FR-5: track every key written so tmdb:cache-clear can remove them without tag support. */
    private function rememberKeys(array $keys): void
    {
        if (self::usesTaggableStore()) {
            return; // The tag itself is enough to find and flush every entry.
        }

        $registry = Cache::get(self::CACHE_REGISTRY_KEY, []);
        $registry = array_values(array_unique(array_merge($registry, $keys)));
        Cache::forever(self::CACHE_REGISTRY_KEY, $registry);
    }

    /** The cache repository to read/write TMDB entries through: tagged when the store allows it. */
    public static function cacheStore(): Repository
    {
        return self::usesTaggableStore() ? Cache::tags(['tmdb']) : Cache::store();
    }

    public static function usesTaggableStore(): bool
    {
        return Cache::getStore() instanceof TaggableStore;
    }

    public static function registryKey(): string
    {
        return self::CACHE_REGISTRY_KEY;
    }
}
