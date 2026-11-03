<?php

namespace App\Http\Controllers;

use App\Exceptions\TmdbMovieNotFoundException;
use App\Models\Movie;
use App\Services\LocalMovieService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ReviewController extends Controller
{
    public function store(Request $request, int $id, LocalMovieService $localMovies): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['nullable', 'string', 'max:5000'],
        ]);

        // A saved review can be checked without making another TMDB request.
        $existingMovie = Movie::where('tmdb_id', $id)->first();
        if ($existingMovie && $request->user()->reviews()->where('movie_id', $existingMovie->id)->exists()) {
            return redirect()->route('movies.show', $id)
                ->withErrors(['review' => 'You have already reviewed this movie.']);
        }

        try {
            $movie = $localMovies->findOrCreate($id);
        } catch (TmdbMovieNotFoundException $e) {
            abort(404, 'This movie could not be found.');
        } catch (ConnectionException | RequestException | RuntimeException $e) {
            report($e);

            return redirect()->route('movies.show', $id)
                ->withErrors(['movie' => 'Movie details are temporarily unavailable. Please try again later.'])
                ->withInput();
        }

        // firstOrCreate keeps the unique user/movie pair safe if two submissions race.
        $review = $request->user()->reviews()->firstOrCreate(
            ['movie_id' => $movie->id],
            ['rating' => $validated['rating'], 'body' => $validated['body'] ?? null]
        );

        if (! $review->wasRecentlyCreated) {
            return redirect()->route('movies.show', $id)
                ->withErrors(['review' => 'You have already reviewed this movie.']);
        }

        return redirect()->route('movies.show', $id)
            ->with('status', 'Your review was added.');
    }
}
