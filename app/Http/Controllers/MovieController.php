<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\MovieList;
use App\Services\DiscussionService;
use App\Services\MovieApiService;
use App\Services\ReviewCommentService;
use App\Services\ReviewSummaryService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class MovieController extends Controller
{
    /** TMDB's own limit for the page parameter. */
    private const MAX_TMDB_PAGE = 500;

    public function index(Request $request, MovieApiService $movieApiService): View
    {
        $validated = $request->validate([
            // "mode" is still accepted so older links keep working; the page now uses one form.
            'mode' => ['nullable', 'in:search,discover'],
            'query' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', Rule::in(array_keys(config('movies.genres')))],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'rating' => ['nullable', 'numeric', 'between:0,10'],
            'language' => ['nullable', Rule::in(array_keys(config('movies.languages')))],
            'sort' => ['nullable', Rule::in(array_keys(config('movies.sorts')))],
            'page' => ['nullable', 'integer', 'between:1,'.self::MAX_TMDB_PAGE],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $sort = $validated['sort'] ?? null;
        $filters = [
            'genre' => $validated['genre'] ?? '',
            'year' => $validated['year'] ?? '',
            'rating' => $validated['rating'] ?? '',
            'language' => $validated['language'] ?? '',
            'sort' => $sort ?? '',
        ];
        $page = (int) ($validated['page'] ?? 1);

        $hasQuery = $query !== '';
        $hasFilters = $filters['genre'] !== '' || $filters['year'] !== ''
            || $filters['rating'] !== '' || $filters['language'] !== '' || $sort !== null;

        // Three cases: a title (with optional filters), filters only, or nothing yet.
        $mode = $hasQuery ? 'search' : (($hasFilters || ($validated['mode'] ?? null) === 'discover') ? 'discover' : 'browse');
        $browsing = $mode === 'browse';
        $searched = ! $browsing;
        // Genre, rating and language cannot be sent to TMDB's title search; they are applied here.
        $filteredLocally = $hasQuery && ($filters['genre'] !== '' || $filters['rating'] !== '' || $filters['language'] !== '');

        $movies = [];
        $totalPages = 1;
        $totalResults = 0;
        $error = null;

        try {
            if ($mode === 'search') {
                $data = $movieApiService->searchMovies($query, $page, $filters['year'] !== '' ? (int) $filters['year'] : null);
                $movies = $this->applyLocalFilters($data['results'] ?? [], $filters);
            } elseif ($mode === 'discover') {
                $data = $movieApiService->discoverMovies(array_merge($filters, [
                    'sort' => $sort ?? 'popularity.desc',
                    'page' => $page,
                ]));
                $movies = $data['results'] ?? [];
            } else {
                // No search and no filters yet: show popular movies so the page is never empty.
                $data = $movieApiService->discoverMovies(['sort' => 'popularity.desc', 'page' => $page]);
                $movies = $data['results'] ?? [];
            }

            // TMDB never returns more than 500 pages.
            $totalPages = max(1, min((int) ($data['total_pages'] ?? 1), self::MAX_TMDB_PAGE));
            $totalResults = (int) ($data['total_results'] ?? count($movies));
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);
            $error = __('Movies are temporarily unavailable. Please try again later.');
        }
        // Which of these cards are already in the watchlist: one query for the whole page (S3-01).
        $watchlistTmdbIds = $movies === []
            ? []
            : $request->user()->watchlistMovies()
                ->whereIn('movies.tmdb_id', collect($movies)->pluck('id')->filter()->all())
                ->pluck('movies.tmdb_id')
                ->map(fn ($id) => (int) $id)
                ->all();

        return view('movies.index', [
            'movies' => $movies,
            'query' => $query,
            'filters' => $filters,
            'mode' => $mode,
            'error' => $error,
            'searched' => $searched,
            'browsing' => $browsing,
            'filteredLocally' => $filteredLocally,
            'filtersOpen' => $hasFilters,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalResults' => $totalResults,
            'genres' => config('movies.genres'),
            'languages' => config('movies.languages'),
            'sorts' => config('movies.sorts'),
            'ratings' => config('movies.ratings'),
            'watchlistTmdbIds' => $watchlistTmdbIds,
        ]);
    }

    /**
     * Apply genre, minimum rating, language and sort to one page of title-search results.
     * TMDB includes genre_ids, vote_average, original_language and popularity in each result.
     */
    private function applyLocalFilters(array $results, array $filters): array
    {
        $movies = collect($results);

        if ($filters['genre'] !== '') {
            $genreId = (int) $filters['genre'];
            $movies = $movies->filter(fn (array $movie) => in_array($genreId, $movie['genre_ids'] ?? [], true));
        }

        if ($filters['rating'] !== '') {
            $minimum = (float) $filters['rating'];
            $movies = $movies->filter(fn (array $movie) => (float) ($movie['vote_average'] ?? 0) >= $minimum);
        }

        if ($filters['language'] !== '') {
            $movies = $movies->filter(fn (array $movie) => ($movie['original_language'] ?? null) === $filters['language']);
        }

        // Without a chosen sort, keep TMDB's "best match" order.
        $movies = match ($filters['sort']) {
            'popularity.desc' => $movies->sortByDesc(fn (array $movie) => (float) ($movie['popularity'] ?? 0)),
            'vote_average.desc' => $movies->sortByDesc(fn (array $movie) => (float) ($movie['vote_average'] ?? 0)),
            'primary_release_date.desc' => $movies->sortByDesc(fn (array $movie) => $movie['release_date'] ?? ''),
            'primary_release_date.asc' => $movies->sortBy(fn (array $movie) => ($movie['release_date'] ?? '') ?: '9999'),
            default => $movies,
        };

        return $movies->values()->all();
    }

    public function upcoming(Request $request, MovieApiService $movieApiService): View
    {
        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'between:1,'.self::MAX_TMDB_PAGE],
        ]);

        $page = (int) ($validated['page'] ?? 1);
        $movies = [];
        $totalPages = 1;
        $error = null;

        try {
            $data = $movieApiService->upcomingMovies($page);
            $today = now()->toDateString();

            // TMDB is already asked for future dates; this is a safety net so a past
            // or missing release date can never be shown.
            $movies = collect($data['results'] ?? [])
                ->filter(fn (array $movie) => ! empty($movie['release_date']) && $movie['release_date'] > $today)
                ->values()
                ->all();

            $totalPages = max(1, min((int) ($data['total_pages'] ?? 1), self::MAX_TMDB_PAGE));
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);
            $error = __('Upcoming movies are temporarily unavailable. Please try again later.');
        }

        return view('movies.upcoming', compact('movies', 'page', 'totalPages', 'error'));
    }

    public function show(Request $request, int $id, MovieApiService $movieApiService, DiscussionService $discussions, ReviewSummaryService $reviewSummaries): Response
    {
        $options = $request->validate([
            'sort' => ['nullable', 'in:newest,helpful'],
            'sentiment' => ['nullable', 'in:positive,neutral,negative'],
            'region' => ['nullable', Rule::in(array_keys(config('movies.regions')))],
        ]);
        $reviewSort = $options['sort'] ?? 'newest';
        $sentiment = $options['sentiment'] ?? null;
        // Where to watch (S3-37): region from the query string, else the session, else LB (FR-3).
        if (isset($options['region'])) {
            $request->session()->put('where_to_watch_region', $options['region']);
        }
        $region = $options['region'] ?? $request->session()->get('where_to_watch_region', 'LB');

        try {
            $movie = $movieApiService->getMovieDetails($id);
            $localMovie = Movie::where('tmdb_id', $id)->first();
            // Button state for the watchlist partial (S3-01): one exists() query.
            $inWatchlist = $localMovie !== null
                && $request->user()->watchlistItems()->where('movie_id', $localMovie->id)->exists();
            // Discussions section (S3-11): up to 5 rooms I can see, plus the total for "All discussions (n)".
            $discussionRooms = $localMovie ? $discussions->roomsForMovie($localMovie, $request->user()) : collect();
            // Fewer rooms than the section shows means these are all of them; only a full section needs a count.
            $discussionCount = $discussionRooms->count() < DiscussionService::ROOMS_ON_MOVIE_PAGE
                ? $discussionRooms->count()
                : $discussions->visibleRooms($request->user())->where('movie_id', $localMovie->id)->count();
            $userReview = $localMovie?->reviews()
                ->where('user_id', auth()->id())
                ->first();
            // Visible reviews grouped by sentiment: one query gives the sentiment bars,
            // the number of ratings and the average rating.
            $bySentiment = $localMovie
                ? DB::table('reviews')
                    ->where('movie_id', $localMovie->id)
                    ->where('is_hidden', false)
                    ->groupBy('sentiment')
                    ->selectRaw('sentiment, COUNT(*) AS total, SUM(rating) AS rating_sum')
                    ->get()
                : collect();
            $ratingCount = (int) $bySentiment->sum('total');
            $averageRating = $ratingCount ? (float) ($bySentiment->sum('rating_sum') / $ratingCount) : null;
            $sentimentCounts = $bySentiment->pluck('total', 'sentiment');
            $sentimentTotal = (int) ($sentimentCounts->get('positive', 0) + $sentimentCounts->get('neutral', 0) + $sentimentCounts->get('negative', 0));
            $reviews = $localMovie?->reviews()
                ->where('is_hidden', false)
                ->when($sentiment, fn ($query) => $query->where('sentiment', $sentiment))
                ->with('user')
                ->withCount(['likes', 'comments'])
                ->withExists(['likes as liked_by_me' => fn ($query) => $query->where('user_id', auth()->id())]);

            if ($reviewSort === 'helpful') {
                $reviews?->orderByDesc('likes_count');
            }

            // The pager's total is already known from the grouped query above, so it is not counted again.
            $reviewTotal = $sentiment ? (int) $sentimentCounts->get($sentiment, 0) : $ratingCount;

            $reviews = $reviews?->latest()
                ->orderByDesc('id')
                ->paginate(10, ['*'], 'page', null, $reviewTotal)
                ->appends(array_filter(['sort' => $reviewSort, 'sentiment' => $sentiment]));

            if ($reviews) {
                app(ReviewCommentService::class)->attachPreview($reviews->getCollection());
            }

            return response()->view('movies.show', [
                'movie' => $movie,
                'hasReviewed' => $userReview !== null,
                'userReview' => $userReview,
                'ratingCount' => $ratingCount,
                'averageRating' => $averageRating,
                'reviews' => $reviews,
                'reviewSort' => $reviewSort,
                'sentiment' => $sentiment,
                'sentimentCounts' => $sentimentCounts,
                'sentimentTotal' => $sentimentTotal,
                'director' => $this->directorNames($movie),
                'runtime' => $this->formatRuntime($movie['runtime'] ?? null),
                'cast' => array_slice($movie['credits']['cast'] ?? [], 0, 10),
                'trailerKey' => $this->trailerKey($movie),
                'recommendations' => array_slice($movie['recommendations']['results'] ?? [], 0, 12),
                'myLists' => $this->listsForAddMenu($request, $localMovie?->id),
                'inWatchlist' => $inWatchlist,
                // Discussions section (S3-11).
                'discussionRooms' => $discussionRooms,
                'discussionCount' => $discussionCount,
                // «What members say» (S4-21): null hides the card.
                'reviewSummary' => $localMovie ? $reviewSummaries->forMoviePage($localMovie) : null,
                // Where to watch (S3-37).
                'region' => $region,
                'regions' => config('movies.regions'),
                'whereToWatch' => $this->whereToWatch($movie, $region),
                'error' => null,
            ]);
        } catch (RequestException $e) {
            report($e);

            $notFound = $e->response->status() === 404;

            return response()->view('movies.show', [
                'movie' => null,
                'error' => $notFound
                    ? __('This movie could not be found.')
                    : __('Movie details are temporarily unavailable. Please try again later.'),
                // A TMDB outage is a normal page with a calm notice, not a server error (S4-18 FR-5).
                'unavailable' => ! $notFound,
            ], $notFound ? 404 : 200);
        } catch (ConnectionException|RuntimeException $e) {
            report($e);

            return response()->view('movies.show', [
                'movie' => null,
                'error' => __('Movie details are temporarily unavailable. Please try again later.'),
                'unavailable' => true,
            ]);
        }
    }

    /**
     * The signed-in user's lists for the "Add to list" menu, each marked with
     * has_movie = true when this movie is already in it. $localMovieId is null
     * while the movie has not been saved in our database yet.
     */
    private function listsForAddMenu(Request $request, ?int $localMovieId)
    {
        $userId = $request->user()->id;

        // Lists I own, and lists shared with me as an editor (S3-36 FR-5).
        return MovieList::query()
            ->where(function ($query) use ($userId) {
                $query->where('user_id', $userId)
                    ->orWhereHas('collaborators', fn ($query) => $query->whereKey($userId));
            })
            ->withExists(['movies as has_movie' => fn ($query) => $query->where('movies.id', $localMovieId ?? 0)])
            ->orderBy('title')
            ->get(['id', 'title', 'is_public']);
    }

    /**
     * The YouTube key of the best trailer TMDB has for this movie, or null.
     * Prefers official trailers, then any trailer, then a teaser.
     */
    private function trailerKey(array $movie): ?string
    {
        $video = collect($movie['videos']['results'] ?? [])
            ->filter(fn (array $video) => ($video['site'] ?? null) === 'YouTube'
                && in_array($video['type'] ?? null, ['Trailer', 'Teaser'], true)
                // The key goes into an embed URL, so accept only YouTube's id characters.
                && preg_match('/^[A-Za-z0-9_-]{6,20}$/', (string) ($video['key'] ?? '')) === 1)
            ->sortBy(fn (array $video) => [
                ($video['type'] ?? '') === 'Trailer' ? 0 : 1,
                ! empty($video['official']) ? 0 : 1,
            ])
            ->first();

        return $video['key'] ?? null;
    }

    /**
     * Stream/rent/buy providers for this movie in the given region (S3-37), each group
     * sorted by TMDB's own display_priority (FR-2). Empty groups when TMDB has no data
     * for the region (FR-4).
     */
    private function whereToWatch(array $movie, string $region): array
    {
        $data = $movie['watch/providers']['results'][$region] ?? null;

        $sorted = fn (array $providers): array => collect($providers)
            ->sortBy('display_priority')
            ->values()
            ->all();

        return [
            'link' => $data['link'] ?? null,
            'stream' => $sorted($data['flatrate'] ?? []),
            'rent' => $sorted($data['rent'] ?? []),
            'buy' => $sorted($data['buy'] ?? []),
        ];
    }

    /** Names of the director(s) from the TMDB crew list, or null if none. */
    private function directorNames(array $movie): ?string
    {
        $names = collect($movie['credits']['crew'] ?? [])
            ->where('job', 'Director')
            ->pluck('name')
            ->filter()
            ->unique()
            ->implode(', ');

        return $names !== '' ? $names : null;
    }

    /** Turn minutes into "2h 28m" (or "45m"); null when unknown. */
    private function formatRuntime(mixed $minutes): ?string
    {
        $minutes = (int) $minutes;

        if ($minutes <= 0) {
            return null;
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        // Units follow the interface language (S3-31 FR-6); English stays "2h 28m".
        if ($hours === 0) {
            return __(':minutesm', ['minutes' => $rest]);
        }

        return $rest === 0
            ? __(':hoursh', ['hours' => $hours])
            : __(':hoursh :minutesm', ['hours' => $hours, 'minutes' => $rest]);
    }
}
