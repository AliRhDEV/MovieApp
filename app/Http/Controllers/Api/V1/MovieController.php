<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MovieResource;
use App\Models\Movie;
use App\Services\MovieApiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use RuntimeException;

/** Movie search and details through TMDB (S4-06 FR-3). */
class MovieController extends Controller
{
    /** TMDB never returns more than 500 pages of results. */
    private const MAX_TMDB_PAGE = 500;

    /** GET /api/v1/movies?query=&page= */
    public function index(Request $request, MovieApiService $movies): AnonymousResourceCollection|JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'between:1,'.self::MAX_TMDB_PAGE],
        ]);

        try {
            $results = $movies->searchMovies(trim($validated['query']), (int) ($validated['page'] ?? 1));
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);

            return $this->unavailable(__('Movies are temporarily unavailable. Please try again later.'));
        }

        return MovieResource::collection($results['results'] ?? [])->additional([
            'meta' => [
                'page' => (int) ($results['page'] ?? 1),
                'totalPages' => min((int) ($results['total_pages'] ?? 1), self::MAX_TMDB_PAGE),
                'totalResults' => (int) ($results['total_results'] ?? 0),
            ],
        ]);
    }

    /** GET /api/v1/movies/{tmdbId}: TMDB details plus our members' ratings. */
    public function show(int $tmdbId, MovieApiService $movies): MovieResource|JsonResponse
    {
        try {
            $movie = $movies->getMovieDetails($tmdbId);
        } catch (RequestException $e) {
            if ($e->response->status() === 404) {
                return response()->json(['message' => __('This movie could not be found.')], 404);
            }
            report($e);

            return $this->unavailable(__('Movie details are temporarily unavailable. Please try again later.'));
        } catch (ConnectionException|RuntimeException $e) {
            report($e);

            return $this->unavailable(__('Movie details are temporarily unavailable. Please try again later.'));
        }

        // Ratings from visible reviews only, like the movie page (S2-23).
        $ratings = Movie::query()
            ->where('tmdb_id', $tmdbId)
            ->withCount(['reviews as reviews_count' => fn ($query) => $query->where('is_hidden', false)])
            ->withAvg(['reviews as reviews_avg' => fn ($query) => $query->where('is_hidden', false)], 'rating')
            ->first();

        return (new MovieResource($movie))->additional([
            'meta' => [
                'membersRatingsCount' => (int) ($ratings->reviews_count ?? 0),
                'membersAverageRating' => $ratings?->reviews_avg !== null ? round((float) $ratings->reviews_avg, 1) : null,
            ],
        ]);
    }

    private function unavailable(string $message): JsonResponse
    {
        return response()->json(['message' => $message], 503);
    }
}
