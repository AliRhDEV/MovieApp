<?php

namespace App\Services;

use App\Models\Movie;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * "For you" personal recommendations (S3-17). Gathers candidates from the member's
 * favourite genres, favourite people and recently loved reviews, scores and dedupes
 * them, and caches the result for 30 minutes.
 */
class RecommendationService
{
    /** How many favourite genres/people/loved reviews feed the TMDB calls (BR-2). */
    private const MAX_GENRES = 3;

    private const MAX_PEOPLE = 5;

    private const MAX_LOVED = 5;

    /** At most this many suggestions are kept, shown as 2 pages of 20 (FR-1). */
    private const MAX_RESULTS = 40;

    private const CACHE_TTL_SECONDS = 1800;

    public function __construct(private MovieApiService $movieApi) {}

    public static function cacheKey(User $user, ?string $locale = null): string
    {
        // Titles come from TMDB in the member's language (S3-31), so each language is cached separately.
        return "for-you:{$user->id}:".($locale ?? app()->getLocale());
    }

    /** Drop the cached suggestions for this member (FR-7): preferences changed, a review was posted, or a movie was marked watched. */
    public static function forgetFor(User $user): void
    {
        foreach (array_keys(config('localization.locales')) as $locale) {
            Cache::forget(self::cacheKey($user, $locale));
        }
    }

    /**
     * Up to 40 movies chosen for this member, cached for 30 minutes.
     *
     * @return array{movies: array, unavailable: bool, hint: ?string}
     */
    public function forUser(User $user): array
    {
        $cached = Cache::get(self::cacheKey($user));

        if ($cached !== null) {
            return $cached;
        }

        $result = $this->build($user);

        // Don't cache an outage: a brief TMDB blip shouldn't show "unavailable" for 30 minutes.
        if (! $result['unavailable']) {
            Cache::put(self::cacheKey($user), $result, self::CACHE_TTL_SECONDS);
        }

        return $result;
    }

    private function build(User $user): array
    {
        $favoriteGenreIds = $user->favoriteGenres()->pluck('tmdb_id')->map(fn ($id) => (int) $id)->all();
        $favoritePeople = $user->favoritePeople()->get(['people.id', 'people.tmdb_id', 'people.name']);
        $lovedReviews = $user->reviews()
            ->where('rating', '>=', 4)
            ->where('is_hidden', false)
            ->with('movie:id,tmdb_id,title')
            ->latest()
            ->limit(self::MAX_LOVED)
            ->get();

        $hasData = $favoriteGenreIds !== [] || $favoritePeople->isNotEmpty() || $lovedReviews->isNotEmpty();

        if (! $hasData) {
            return $this->fallback($user);
        }

        $requests = $this->buildRequests($favoriteGenreIds, $favoritePeople, $lovedReviews);

        try {
            $responses = $this->movieApi->poolGet($requests);
        } catch (RuntimeException $e) {
            // TMDB is not configured at all: treat it the same as every source failing.
            report($e);
            $responses = array_fill_keys(array_keys($requests), null);
        }

        if (collect($responses)->every(fn ($response) => $response === null)) {
            return ['movies' => [], 'unavailable' => true, 'hint' => null];
        }

        [$candidates, $sources] = $this->mergeCandidates($requests, $responses, $favoritePeople, $lovedReviews);

        $excludedTmdbIds = $this->excludedTmdbIds($user);

        $scored = collect($candidates)
            ->reject(fn (array $movie) => in_array((int) ($movie['id'] ?? 0), $excludedTmdbIds, true))
            ->reject(fn (array $movie) => (int) ($movie['vote_count'] ?? 0) < 50)
            ->reject(fn (array $movie) => (bool) ($movie['adult'] ?? false))
            ->map(function (array $movie) use ($sources, $favoriteGenreIds) {
                $movieSources = $sources[(int) $movie['id']] ?? [];

                $movie['score'] = self::score($movie, [
                    'sourceCount' => count($movieSources),
                    'favoriteGenreIds' => $favoriteGenreIds,
                ]);
                $movie['reason'] = $this->reason($movieSources);

                return $movie;
            })
            ->values()
            ->all();

        usort($scored, function (array $a, array $b) {
            if ($a['score'] !== $b['score']) {
                return $b['score'] <=> $a['score'];
            }

            $voteA = (float) ($a['vote_average'] ?? 0);
            $voteB = (float) ($b['vote_average'] ?? 0);

            if ($voteA !== $voteB) {
                return $voteB <=> $voteA;
            }

            return ($a['id'] ?? 0) <=> ($b['id'] ?? 0);
        });

        return [
            'movies' => array_slice($scored, 0, self::MAX_RESULTS),
            'unavailable' => false,
            'hint' => null,
        ];
    }

    /** Score formula (FR-3), pure and unit-tested without HTTP (NFR-1). */
    public static function score(array $movie, array $context): float
    {
        $sourceCount = (int) ($context['sourceCount'] ?? 0);
        $favoriteGenreIds = $context['favoriteGenreIds'] ?? [];
        $genreIds = array_map('intval', $movie['genre_ids'] ?? []);

        $score = 3 * $sourceCount;

        if (array_intersect($favoriteGenreIds, $genreIds) !== []) {
            $score += 2;
        }

        $score += ((float) ($movie['vote_average'] ?? 0)) / 2;
        $score += min((float) ($movie['popularity'] ?? 0), 100) / 50;

        return $score;
    }

    /** The strongest reason a movie was suggested (FR-5): loved > people > genre. */
    private function reason(array $movieSources): string
    {
        foreach (['loved', 'people', 'genre'] as $type) {
            foreach ($movieSources as $source) {
                if ($source['type'] === $type) {
                    return $source['label'];
                }
            }
        }

        return __('Popular right now');
    }

    /** One TMDB request per favourite genre, one combined request for favourite people, one per loved review (FR-2). */
    private function buildRequests(array $favoriteGenreIds, Collection $favoritePeople, Collection $lovedReviews): array
    {
        $requests = [];

        foreach (array_slice($favoriteGenreIds, 0, self::MAX_GENRES) as $genreId) {
            $requests["genre:{$genreId}"] = [
                'path' => 'discover/movie',
                'parameters' => [
                    'with_genres' => $genreId,
                    'sort_by' => 'popularity.desc',
                    'include_adult' => 'false',
                ],
            ];
        }

        if ($favoritePeople->isNotEmpty()) {
            $requests['people'] = [
                'path' => 'discover/movie',
                'parameters' => [
                    'with_people' => $favoritePeople->take(self::MAX_PEOPLE)->pluck('tmdb_id')->implode(','),
                    'sort_by' => 'popularity.desc',
                    'include_adult' => 'false',
                ],
            ];
        }

        foreach ($lovedReviews as $review) {
            if (! $review->movie) {
                continue;
            }

            $requests['loved:'.$review->movie->tmdb_id] = [
                'path' => 'movie/'.$review->movie->tmdb_id.'/recommendations',
            ];
        }

        return $requests;
    }

    /**
     * Merge every source's results into one candidate list, recording which source(s)
     * returned each movie so it can be scored and given a reason.
     *
     * @return array{0: array<int, array>, 1: array<int, array>}
     */
    private function mergeCandidates(array $requests, array $responses, Collection $favoritePeople, Collection $lovedReviews): array
    {
        $candidates = [];
        $sources = [];

        // Reasons are built in the member's language; the cache key includes the locale (S3-31).
        $peopleLabel = __('With :names', ['names' => $favoritePeople->take(self::MAX_PEOPLE)->pluck('name')->implode(', ')]);
        $lovedTitlesByTmdbId = $lovedReviews->filter(fn ($review) => $review->movie)
            ->keyBy(fn ($review) => $review->movie->tmdb_id)
            ->map(fn ($review) => $review->movie->title);
        $genreNames = collect(config('movies.genres'));

        foreach ($requests as $key => $request) {
            $data = $responses[$key] ?? null;

            if (! is_array($data)) {
                continue;
            }

            [$type, $ref] = str_contains($key, ':') ? explode(':', $key, 2) : [$key, null];

            $label = match ($type) {
                'genre' => __('Because you like :genre', ['genre' => __($genreNames[(int) $ref] ?? 'this genre')]),
                'people' => $peopleLabel,
                'loved' => __('Because you loved :title', ['title' => $lovedTitlesByTmdbId[(int) $ref] ?? __('a movie you loved')]),
                default => __('Popular right now'),
            };

            foreach ($data['results'] ?? [] as $movie) {
                if (empty($movie['id'])) {
                    continue;
                }

                $id = (int) $movie['id'];
                $candidates[$id] ??= $movie;
                $sources[$id][] = ['type' => $type, 'label' => $label];
            }
        }

        return [$candidates, $sources];
    }

    /** TMDB ids already in the member's watch history or reviews (§9). Watchlist movies are kept (FR-4). */
    private function excludedTmdbIds(User $user): array
    {
        return Movie::query()
            ->whereIn('id', $user->watchHistory()->select('movie_id'))
            ->orWhereIn('id', $user->reviews()->select('movie_id'))
            ->pluck('tmdb_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** No preferences and no loved review yet: popular movies with a hint to set preferences (FR-6, US-3). */
    private function fallback(User $user): array
    {
        try {
            $data = $this->movieApi->discoverMovies(['sort' => 'popularity.desc']);
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);

            return ['movies' => [], 'unavailable' => true, 'hint' => null];
        }

        $excludedTmdbIds = $this->excludedTmdbIds($user);

        $movies = collect($data['results'] ?? [])
            ->reject(fn (array $movie) => in_array((int) ($movie['id'] ?? 0), $excludedTmdbIds, true))
            ->take(self::MAX_RESULTS)
            ->all();

        foreach ($movies as &$movie) {
            $movie['reason'] = __('Popular right now');
        }

        return [
            'movies' => $movies,
            'unavailable' => false,
            'hint' => __('Choose your favourite genres to get better suggestions'),
        ];
    }
}
