<?php

namespace App\Http\Controllers;

use App\Exceptions\TmdbMovieNotFoundException;
use App\Http\Requests\StoreWatchlistItemRequest;
use App\Models\Movie;
use App\Services\LocalMovieService;
use App\Services\RecommendationService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class WatchlistController extends Controller
{
    /** Show the signed-in user's watchlist, newest first. */
    public function index(Request $request): View
    {
        $items = $request->user()
            ->watchlistItems()
            ->with('movie')
            ->latest()
            ->latest('id')
            ->paginate(12);

        return view('watchlist.index', compact('items'));
    }

    /** Remove a movie from the signed-in user's watchlist. */
    public function destroy(Request $request, int $item): RedirectResponse
    {
        // Looking the item up through the user means other users' items give a 404.
        $watchlistItem = $request->user()
            ->watchlistItems()
            ->with('movie')
            ->findOrFail($item);

        $title = $watchlistItem->movie->title;

        $watchlistItem->delete();

        return redirect()
            ->route('watchlist.index')
            ->with('status', __(':title was removed from your watchlist.', ['title' => $title]));
    }

    /** Mark a watchlist movie as watched: add a history entry and leave the watchlist. */
    public function watched(Request $request, int $item): RedirectResponse
    {
        $user = $request->user();

        $watchlistItem = $user->watchlistItems()
            ->with('movie')
            ->findOrFail($item);

        DB::transaction(function () use ($user, $watchlistItem) {
            $user->watchHistory()->create([
                'movie_id' => $watchlistItem->movie_id,
                'watched_at' => now(),
            ]);

            $watchlistItem->delete();
        });

        // Watched movies are excluded from "For you" (S3-17, FR-4, FR-7).
        RecommendationService::forgetFor($user);

        return redirect()
            ->route('watchlist.index')
            ->with('status', __(':title was marked as watched.', ['title' => $watchlistItem->movie->title]));
    }

    /** Add a movie to the watchlist from the movie page or a search card (S3-01). */
    public function store(StoreWatchlistItemRequest $request, LocalMovieService $localMovies): RedirectResponse
    {
        try {
            // Saves the movie locally the first time; reuses the saved row afterwards.
            $movie = $localMovies->findOrCreate((int) $request->validated('tmdb_id'));
        } catch (TmdbMovieNotFoundException) {
            return back()->with('watchlist_error', __('This movie could not be found.'));
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);

            return back()->with('watchlist_error', __('The movie could not be added right now. Please try again later.'));
        }

        $alreadyThere = __('":title" is already in your watchlist.', ['title' => $movie->title]);

        // Created through the user, so user_id never comes from the request.
        if ($request->user()->watchlistItems()->where('movie_id', $movie->id)->exists()) {
            return back()->with('watchlist_status', $alreadyThere);
        }

        try {
            $request->user()->watchlistItems()->create(['movie_id' => $movie->id]);
        } catch (UniqueConstraintViolationException) {
            // Two clicks at the same moment: the unique key stopped the duplicate.
            return back()->with('watchlist_status', $alreadyThere);
        }

        return back()->with('watchlist_status', __('Added ":title" to your watchlist.', ['title' => $movie->title]));
    }

    /** Remove a movie by its TMDB id. The saved movie row is kept for reviews and lists. */
    public function removeByMovie(Request $request, int $tmdbId): RedirectResponse
    {
        $title = Movie::where('tmdb_id', $tmdbId)->value('title');

        $removed = $request->user()
            ->watchlistItems()
            ->whereHas('movie', fn ($query) => $query->where('tmdb_id', $tmdbId))
            ->delete();

        if ($removed === 0) {
            return back()->with('watchlist_status', __('This movie was not in your watchlist.'));
        }

        return back()->with('watchlist_status', __('Removed ":title" from your watchlist.', ['title' => $title]));
    }
}
