<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\TmdbMovieNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Movie;
use App\Models\Review;
use App\Services\LocalMovieService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/**
 * Reviews (S4-06 FR-3). Writes go through ReviewPolicy and the Review model, so the
 * sentiment, badges and moderation rules are the same as on the movie page (FR-6).
 */
class ReviewController extends Controller
{
    private const PER_PAGE = 15;

    /** GET /api/v1/movies/{tmdbId}/reviews: the visible reviews of a movie, newest first. */
    public function forMovie(Request $request, int $tmdbId): AnonymousResourceCollection
    {
        $movie = Movie::where('tmdb_id', $tmdbId)->first();

        // A movie nobody has reviewed yet has no local row: that is an empty list, not an error.
        $reviews = Review::query()
            ->where('movie_id', $movie?->id ?? 0)
            ->where('is_hidden', false) // Hidden by a moderator: never shown (S2-23, BR-3).
            ->with(['user', 'movie'])
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE);

        return ReviewResource::collection($reviews);
    }

    /** GET /api/v1/me/reviews: the member's own reviews, hidden ones included and flagged. */
    public function mine(Request $request): AnonymousResourceCollection
    {
        return ReviewResource::collection(
            $request->user()->reviews()->with('movie')->latest()->latest('id')->paginate(self::PER_PAGE)
        );
    }

    /** POST /api/v1/movies/{tmdbId}/reviews: 201, or 409 when the member already reviewed it. */
    public function store(SaveReviewRequest $request, int $tmdbId, LocalMovieService $localMovies): ReviewResource|JsonResponse
    {
        $alreadyReviewed = response()->json(['message' => __('You have already reviewed this movie.')], 409);

        // A saved review can be checked without making another TMDB request.
        $existingMovie = Movie::where('tmdb_id', $tmdbId)->first();
        if ($existingMovie && $request->user()->reviews()->where('movie_id', $existingMovie->id)->exists()) {
            return $alreadyReviewed;
        }

        try {
            $movie = $existingMovie ?? $localMovies->findOrCreate($tmdbId);
        } catch (TmdbMovieNotFoundException) {
            return response()->json(['message' => __('This movie could not be found.')], 404);
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);

            return response()->json(['message' => __('Movie details are temporarily unavailable. Please try again later.')], 503);
        }

        // firstOrCreate keeps the unique member/movie pair safe if two requests race.
        $review = $request->user()->reviews()->firstOrCreate(['movie_id' => $movie->id], $request->reviewAttributes());

        if (! $review->wasRecentlyCreated) {
            return $alreadyReviewed;
        }

        return new ReviewResource($review->refresh()->load('movie'));
    }

    /** PUT /api/v1/reviews/{id}: only the author (403 otherwise, BR-1). */
    public function update(SaveReviewRequest $request, Review $review): ReviewResource
    {
        Gate::authorize('update', $review);

        $review->update($request->reviewAttributes());

        return new ReviewResource($review->refresh()->load('movie'));
    }

    /** DELETE /api/v1/reviews/{id}: only the author; 204. */
    public function destroy(Review $review): Response
    {
        Gate::authorize('delete', $review);

        $review->delete();

        return response()->noContent();
    }
}
