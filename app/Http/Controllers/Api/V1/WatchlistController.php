<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\TmdbMovieNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWatchlistItemRequest;
use App\Http\Resources\WatchlistItemResource;
use App\Services\LocalMovieService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use RuntimeException;

/** The member's watchlist (S4-06 FR-3). Same rules as the web watchlist (S3-01, FR-6). */
class WatchlistController extends Controller
{
    /** GET /api/v1/me/watchlist, newest first. */
    public function index(Request $request): AnonymousResourceCollection
    {
        return WatchlistItemResource::collection(
            $request->user()->watchlistItems()->with('movie')->latest()->latest('id')->paginate(15)
        );
    }

    /** POST /api/v1/me/watchlist { tmdb_id }: 201, or 409 when it is already there. */
    public function store(StoreWatchlistItemRequest $request, LocalMovieService $localMovies): WatchlistItemResource|JsonResponse
    {
        try {
            // Saves the movie locally the first time; reuses the saved row afterwards.
            $movie = $localMovies->findOrCreate((int) $request->validated('tmdb_id'));
        } catch (TmdbMovieNotFoundException) {
            return response()->json(['message' => __('This movie could not be found.')], 404);
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);

            return response()->json(['message' => __('The movie could not be added right now. Please try again later.')], 503);
        }

        $alreadyThere = response()->json(
            ['message' => __('":title" is already in your watchlist.', ['title' => $movie->title])],
            409
        );

        // Created through the member, so user_id never comes from the request (BR-1).
        if ($request->user()->watchlistItems()->where('movie_id', $movie->id)->exists()) {
            return $alreadyThere;
        }

        try {
            $item = $request->user()->watchlistItems()->create(['movie_id' => $movie->id]);
        } catch (UniqueConstraintViolationException) {
            // Two requests at the same moment: the unique key stopped the duplicate.
            return $alreadyThere;
        }

        return new WatchlistItemResource($item->setRelation('movie', $movie));
    }

    /** DELETE /api/v1/me/watchlist/{tmdbId}: 204, or 404 when it was not there. */
    public function destroy(Request $request, int $tmdbId): Response|JsonResponse
    {
        $removed = $request->user()
            ->watchlistItems()
            ->whereHas('movie', fn ($query) => $query->where('tmdb_id', $tmdbId))
            ->delete();

        if ($removed === 0) {
            return response()->json(['message' => __('This movie was not in your watchlist.')], 404);
        }

        return response()->noContent();
    }
}
