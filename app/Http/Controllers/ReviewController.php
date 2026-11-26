<?php

namespace App\Http\Controllers;

use App\Exceptions\TmdbMovieNotFoundException;
use App\Models\Movie;
use App\Models\Review;
use App\Services\LocalMovieService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

class ReviewController extends Controller
{
    public function store(Request $request, int $id, LocalMovieService $localMovies): RedirectResponse
    {
        $validated = $this->validatedReview($request);

        // A saved review can be checked without making another TMDB request.
        $existingMovie = Movie::where('tmdb_id', $id)->first();
        if ($existingMovie && $request->user()->reviews()->where('movie_id', $existingMovie->id)->exists()) {
            return redirect()->route('movies.show', $id)
                ->withErrors(['review' => __('You have already reviewed this movie.')]);
        }

        try {
            $movie = $localMovies->findOrCreate($id);
        } catch (TmdbMovieNotFoundException $e) {
            abort(404, __('This movie could not be found.'));
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);

            return redirect()->route('movies.show', $id)
                ->withErrors(['movie' => __('Movie details are temporarily unavailable. Please try again later.')])
                ->withInput();
        }

        // firstOrCreate keeps the unique user/movie pair safe if two submissions race.
        $review = $request->user()->reviews()->firstOrCreate(
            ['movie_id' => $movie->id],
            [
                'rating' => $validated['rating'],
                'body' => $validated['body'] ?? null,
                'has_spoilers' => $validated['has_spoilers'] ?? false,
            ]
        );

        if (! $review->wasRecentlyCreated) {
            return redirect()->route('movies.show', $id)
                ->withErrors(['review' => __('You have already reviewed this movie.')]);
        }

        return redirect()->route('movies.show', $id)
            ->with('status', __('Your review was added.'));
    }

    public function edit(Review $review): View
    {
        Gate::authorize('update', $review);

        $review->load('movie');

        return view('reviews.edit', compact('review'));
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        Gate::authorize('update', $review);

        $validated = $this->validatedReview($request);
        $review->update([
            'rating' => $validated['rating'],
            'body' => $validated['body'] ?? null,
            'has_spoilers' => $validated['has_spoilers'] ?? false,
        ]);

        return redirect()->route('movies.show', $review->movie->tmdb_id)
            ->with('status', __('Your review was updated.'));
    }

    public function destroy(Review $review): RedirectResponse
    {
        Gate::authorize('delete', $review);

        $tmdbId = $review->movie->tmdb_id;
        $review->delete();

        return redirect()->route('movies.show', $tmdbId)
            ->with('status', __('Your review was deleted.'));
    }

    private function validatedReview(Request $request): array
    {
        return $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['nullable', 'string', 'max:5000'],
            'has_spoilers' => ['sometimes', 'boolean'],
        ]);
    }
}
