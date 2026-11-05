<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Services\MovieApiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class MovieController extends Controller
{
    /** TMDB's own limit for the page parameter. */
    private const MAX_TMDB_PAGE = 500;

    public function index(Request $request, MovieApiService $movieApiService): View
    {
        $validated = $request->validate([
            'mode' => ['nullable', 'in:search,discover'],
            'query' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', 'in:28,12,16,35,80,18,27,878,53,10749,14,99,10751,9648,36,10402,10752,37,10770'],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'rating' => ['nullable', 'numeric', 'between:0,10'],
            'language' => ['nullable', 'in:en,fr,ar,es,ja,ko,hi'],
            'sort' => ['nullable', 'in:popularity.desc,vote_average.desc,primary_release_date.desc,primary_release_date.asc'],
            'page' => ['nullable', 'integer', 'between:1,' . self::MAX_TMDB_PAGE],
        ]);

        $mode = $validated['mode'] ?? 'search';
        $query = trim((string) ($validated['query'] ?? ''));
        $filters = [
            'genre' => $validated['genre'] ?? '',
            'year' => $validated['year'] ?? '',
            'rating' => $validated['rating'] ?? '',
            'language' => $validated['language'] ?? '',
            'sort' => $validated['sort'] ?? 'popularity.desc',
        ];
        $page = (int) ($validated['page'] ?? 1);
        $filters['page'] = $page;

        $movies = [];
        $totalPages = 1;
        $totalResults = 0;
        $error = null;
        $searched = $mode === 'discover' || $query !== '';
        // No search and no filters yet: show popular movies so the page is never empty.
        $browsing = ! $searched;

        try {
            if ($browsing) {
                $data = $movieApiService->discoverMovies([
                    'sort' => 'popularity.desc',
                    'page' => $page,
                ]);
            } else {
                $data = $mode === 'discover'
                    ? $movieApiService->discoverMovies($filters)
                    : $movieApiService->searchMovies($query, $page);
            }

            $movies = $data['results'] ?? [];
            // TMDB never returns more than 500 pages.
            $totalPages = max(1, min((int) ($data['total_pages'] ?? 1), self::MAX_TMDB_PAGE));
            $totalResults = (int) ($data['total_results'] ?? count($movies));
        } catch (ConnectionException | RequestException | RuntimeException $e) {
            report($e);
            $error = 'Movies are temporarily unavailable. Please try again later.';
        }

        return view('movies.index', compact(
            'movies', 'query', 'filters', 'mode', 'error', 'searched', 'browsing',
            'page', 'totalPages', 'totalResults'
        ));
    }

    public function upcoming(Request $request, MovieApiService $movieApiService): View
    {
        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'between:1,' . self::MAX_TMDB_PAGE],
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
                ->filter(fn (array $movie) => !empty($movie['release_date']) && $movie['release_date'] > $today)
                ->values()
                ->all();

            $totalPages = max(1, min((int) ($data['total_pages'] ?? 1), self::MAX_TMDB_PAGE));
        } catch (ConnectionException | RequestException | RuntimeException $e) {
            report($e);
            $error = 'Upcoming movies are temporarily unavailable. Please try again later.';
        }

        return view('movies.upcoming', compact('movies', 'page', 'totalPages', 'error'));
    }

    public function show(Request $request, int $id, MovieApiService $movieApiService): Response
    {
        $reviewSort = $request->validate([
            'sort' => ['nullable', 'in:newest,helpful'],
        ])['sort'] ?? 'newest';

        try {
            $movie = $movieApiService->getMovieDetails($id);
            $localMovie = Movie::where('tmdb_id', $id)->first();
            $userReview = $localMovie?->reviews()
                ->where('user_id', auth()->id())
                ->first();
            $ratings = $localMovie
                ? DB::table('reviews')
                    ->where('movie_id', $localMovie->id)
                    ->where('is_hidden', false)
                    ->selectRaw('COUNT(*) AS rating_count, AVG(rating) AS average_rating')
                    ->first()
                : null;
            $ratingCount = (int) ($ratings?->rating_count ?? 0);
            $averageRating = $ratingCount ? (float) $ratings->average_rating : null;
            $reviews = $localMovie?->reviews()
                ->where('is_hidden', false)
                ->with('user')
                ->withCount('likes')
                ->withExists(['likes as liked_by_me' => fn ($query) => $query->where('user_id', auth()->id())]);

            if ($reviewSort === 'helpful') {
                $reviews?->orderByDesc('likes_count');
            }

            $reviews = $reviews?->latest()
                ->orderByDesc('id')
                ->paginate(10)
                ->appends(['sort' => $reviewSort]);

            return response()->view('movies.show', [
                'movie' => $movie,
                'hasReviewed' => $userReview !== null,
                'userReview' => $userReview,
                'ratingCount' => $ratingCount,
                'averageRating' => $averageRating,
                'reviews' => $reviews,
                'reviewSort' => $reviewSort,
                'director' => $this->directorNames($movie),
                'runtime' => $this->formatRuntime($movie['runtime'] ?? null),
                'cast' => array_slice($movie['credits']['cast'] ?? [], 0, 10),
                'myLists' => $this->listsForAddMenu($request, $id),
                'error' => null,
            ]);
        } catch (RequestException $e) {
            report($e);

            $notFound = $e->response->status() === 404;

            return response()->view('movies.show', [
                'movie' => null,
                'error' => $notFound
                    ? 'This movie could not be found.'
                    : 'Movie details are temporarily unavailable. Please try again later.',
            ], $notFound ? 404 : 503);
        } catch (ConnectionException | RuntimeException $e) {
            report($e);

            return response()->view('movies.show', [
                'movie' => null,
                'error' => 'Movie details are temporarily unavailable. Please try again later.',
            ], 503);
        }
    }

    /**
     * The signed-in user's lists for the "Add to list" menu, each marked with
     * has_movie = true when this movie is already in it.
     */
    private function listsForAddMenu(Request $request, int $tmdbId)
    {
        $localMovieId = Movie::where('tmdb_id', $tmdbId)->value('id');

        return $request->user()
            ->movieLists()
            ->withExists(['movies as has_movie' => fn ($query) => $query->where('movies.id', $localMovieId ?? 0)])
            ->orderBy('title')
            ->get(['id', 'title', 'is_public']);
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

        if ($hours === 0) {
            return "{$rest}m";
        }

        return $rest === 0 ? "{$hours}h" : "{$hours}h {$rest}m";
    }
}
