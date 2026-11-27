<?php

namespace App\Http\Controllers;

use App\Events\BadgeActivityOccurred;
use App\Exceptions\TmdbMovieNotFoundException;
use App\Models\Movie;
use App\Models\MovieList;
use App\Services\LocalMovieService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/** Adding movies to a list and removing them (S2-21). */
class MovieListItemController extends Controller
{
    public function store(Request $request, LocalMovieService $localMovies): RedirectResponse
    {
        $validated = $request->validate([
            'list_id' => ['required', 'integer'],
            'tmdb_id' => ['required', 'integer', 'min:1'],
        ]);

        $list = MovieList::findOrFail($validated['list_id']);

        // Owner or editor can add movies (403 for anyone else, S3-36 FR-3).
        Gate::authorize('update', $list);

        try {
            // Saves the movie locally the first time; reuses the saved row afterwards.
            $movie = $localMovies->findOrCreate((int) $validated['tmdb_id']);
        } catch (TmdbMovieNotFoundException $e) {
            return back()->with('list_error', __('This movie could not be found.'));
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);

            return back()->with('list_error', __('The movie could not be added right now. Please try again later.'));
        }

        // A movie appears only once per list.
        if ($list->movies()->whereKey($movie->id)->exists()) {
            return back()->with('list_status', __('":movie" is already in ":list".', ['movie' => $movie->title, 'list' => $list->title]));
        }

        try {
            // Who added it (S3-36 FR-4): the owner or the editor who just did this.
            $list->movies()->attach($movie->id, ['added_by' => $request->user()->id]);
        } catch (UniqueConstraintViolationException $e) {
            // Two clicks at the same moment: the database unique key stopped the duplicate.
            return back()->with('list_status', __('":movie" is already in ":list".', ['movie' => $movie->title, 'list' => $list->title]));
        }

        if ($list->is_public) {
            event(new BadgeActivityOccurred($list->user_id, 'list'));
        }

        return back()->with('list_status', __('Added ":movie" to ":list".', ['movie' => $movie->title, 'list' => $list->title]));
    }

    public function destroy(MovieList $list, Movie $movie): RedirectResponse
    {
        Gate::authorize('update', $list);

        // Only the link is removed; the movie stays saved for other lists and reviews.
        $list->movies()->detach($movie->id);

        return redirect()
            ->route('lists.show', $list)
            ->with('status', __('Removed ":title" from the list.', ['title' => $movie->title]));
    }
}
