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

    /** App locale TMDB should answer in; null means the current interface language (S3-31). */
    private ?string $locale = null;

    /**
     * The same service, answering in a fixed language instead of the interface language.
     * Movies and people saved in our database always use English (inLocale('en')).
     */
    public function inLocale(string $locale): static
    {
        $copy = clone $this;
        $copy->locale = $locale;

        return $copy;
    }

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

    /** Search people (actors, directors) by name, for the global search (S4-16). */
    public function searchPeople(string $name, int $page = 1): array
    {
        return $this->get('search/person', [
            'query' => $name,
            'include_adult' => 'false',
            'page' => max(1, $page),
        ]);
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

    /** This week's trending movies on TMDB, for the guest landing page (S4-17 FR-3). */
    public function trendingMovies(): array
    {
        return $this->get('trending/movie/week', []);
    }

    /** Movies of one genre releasing from tomorrow up to $days days ahead, most popular first (S3-39). */
    public function upcomingMoviesInGenre(int $genreId, int $days): array
    {
        return $this->get('discover/movie', [
            'with_genres' => $genreId,
            'primary_release_date.gte' => now()->addDay()->toDateString(),
            'primary_release_date.lte' => now()->addDays($days)->toDateString(),
            'sort_by' => 'popularity.desc',
            'include_adult' => 'false',
        ]);
    }

    /** Fetch details, cast, videos (trailers) and recommendations in a single TMDB request. */
    public function getMovieDetails(int $id): array
    {
        $language = $this->tmdbLanguage();

        $movie = $this->get('movie/'.$id, [
            // 'watch/providers' adds the where-to-watch data (S3-37) to this same request.
            'append_to_response' => 'credits,videos,recommendations,watch/providers',
            // Trailers are usually only published in English, so keep those too (S3-31).
            'include_video_language' => substr($language, 0, 2).',en,null',
        ]);

        // TMDB often has no Arabic or French overview: show the English one instead (S3-31 FR-5).
        if (empty($movie['overview']) && $language !== 'en-US') {
            $movie['overview'] = $this->get('movie/'.$id, ['language' => 'en-US'])['overview'] ?? '';
        }

        return $movie;
    }

    /** Fetch a person (actor, director) and their movie credits in a single TMDB request. */
    public function getPerson(int $id): array
    {
        return $this->get('person/'.$id, [
            'append_to_response' => 'movie_credits',
        ]);
    }

    /** A person's movie credits (cast and crew) on their own, cached like every other TMDB call (S4-24). */
    public function personMovieCredits(int $id): array
    {
        return $this->get('person/'.$id.'/movie_credits');
    }

    /** A movie's full cast and crew, cached (S4-24). */
    public function movieCredits(int $id): array
    {
        return $this->get('movie/'.$id.'/credits');
    }

    /**
     * Like poolGet(), but each request is answered from the TMDB cache when it is there and only the
     * missing ones go out, $batch at a time. Fresh answers are cached the same way get() caches them
     * (same keys, same time to live, same stale copy), so a later single call or page view reuses them.
     * A request that fails resolves to null. Used by the actor connections search (S4-24 NFR-1).
     *
     * @param  array<string, array{path: string, parameters?: array}>  $requests
     * @return array<string, array|null>
     */
    public function cachedPool(array $requests, int $batch = 10): array
    {
        $results = [];
        $missing = [];

        foreach ($requests as $key => $request) {
            $cached = self::cacheStore()->get('tmdb:'.$this->cacheKey($request['path'], $request['parameters'] ?? []));

            if (is_array($cached)) {
                $results[$key] = $cached;
            } else {
                $missing[$key] = $request;
            }
        }

        foreach (array_chunk($missing, max(1, $batch), true) as $chunk) {
            foreach ($this->poolGet($chunk) as $key => $data) {
                $results[$key] = $data;

                if ($data === null) {
                    continue;
                }

                $request = $requests[$key];
                $cacheKey = $this->cacheKey($request['path'], $request['parameters'] ?? []);

                self::cacheStore()->put('tmdb:'.$cacheKey, $data, $this->ttlFor($request['path'], null));
                self::cacheStore()->put('stale:'.$cacheKey, $data, now()->addDays((int) config('movies.stale_ttl_days', 7)));
                $this->rememberKeys(['tmdb:'.$cacheKey, 'stale:'.$cacheKey]);
            }
        }

        // Same order as the caller asked for.
        return array_replace(array_fill_keys(array_keys($requests), null), $results);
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
                    ->get($baseUrl.'/'.ltrim($request['path'], '/'), ($request['parameters'] ?? []) + ['language' => $this->tmdbLanguage()]);
            }
        });

        $results = [];

        foreach ($requests as $key => $request) {
            $response = $responses[$key] ?? null;

            if (! $response instanceof Response || ! $response->successful()) {
                self::logFailure($request['path'], $response instanceof Response ? $response->status() : null);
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
            self::logFailure($path, null);

            return $this->staleOrRethrow($staleKey, $e);
        } catch (RequestException $e) {
            self::logFailure($path, $e->response->status());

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
            ->get($baseUrl.'/'.ltrim($path, '/'), $parameters + ['language' => $this->tmdbLanguage()]);

        $response->throw();

        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException('TMDB returned an invalid response.');
        }

        return $data;
    }

    /**
     * One structured warning per failed TMDB call, so the production alert can count them
     * (S4-07 FR-4, FR-5). Only the endpoint path and the status are logged: never the query
     * string, the token or anything a member typed (BR-1). A 404 is a normal answer
     * (unknown movie or person), not a TMDB failure, so it is not logged.
     */
    private static function logFailure(string $path, ?int $status): void
    {
        if ($status === 404) {
            return;
        }

        Log::warning('TMDB request failed', [
            'path' => ltrim($path, '/'),
            'status' => $status ?? 'connection error',
        ]);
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

    /** FR-1: path + sorted parameters (+ the TMDB language), so identical requests share a key. */
    private function cacheKey(string $path, array $parameters): string
    {
        // The language actually sent: inLocale() or an explicit one can differ from the interface.
        $parameters += ['language' => $this->tmdbLanguage()];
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

        // A response that expired and was fetched again is already listed: nothing to write.
        if (array_diff($keys, $registry) === []) {
            return;
        }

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

    /** TMDB language code for the chosen locale: en-US, ar-LB or fr-FR (S3-31 FR-5). */
    private function tmdbLanguage(): string
    {
        $locale = $this->locale ?? app()->getLocale();

        return config("localization.locales.{$locale}.tmdb", 'en-US');
    }
}
