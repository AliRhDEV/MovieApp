<?php

namespace App\Http\Controllers;

use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Personal movie recommendations (S3-17): genres, people and loved reviews, or popular as a fallback. */
class ForYouController extends Controller
{
    /** Suggestions are shown as 2 pages of 20 (FR-1). */
    private const PER_PAGE = 20;

    public function index(Request $request, RecommendationService $recommendations): View
    {
        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'in:1,2'],
        ]);
        $page = (int) ($validated['page'] ?? 1);

        $result = $recommendations->forUser($request->user());
        $allMovies = $result['movies'];
        $totalResults = count($allMovies);
        $totalPages = max(1, (int) ceil($totalResults / self::PER_PAGE));

        // A requested page beyond what exists (e.g. ?page=2 with only 15 results) falls
        // back to the last real page, rather than rendering an empty "no suggestions" page.
        $page = min($page, $totalPages);

        $pageMovies = array_slice($allMovies, ($page - 1) * self::PER_PAGE, self::PER_PAGE);

        // Which of these cards are already in the watchlist: one query for the page (S3-01).
        $watchlistTmdbIds = $pageMovies === []
            ? []
            : $request->user()->watchlistMovies()
                ->whereIn('movies.tmdb_id', collect($pageMovies)->pluck('id')->filter()->all())
                ->pluck('movies.tmdb_id')
                ->map(fn ($id) => (int) $id)
                ->all();

        return view('for-you.index', [
            'movies' => $pageMovies,
            'page' => $page,
            'totalPages' => $totalPages,
            'unavailable' => $result['unavailable'],
            'hint' => $result['hint'],
            'watchlistTmdbIds' => $watchlistTmdbIds,
        ]);
    }
}
