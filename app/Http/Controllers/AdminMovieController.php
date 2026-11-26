<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminMovieController extends Controller
{
    /** Rows that are deleted together with a movie (foreign keys cascade). */
    private const USAGE_COUNTS = ['reviews', 'movieListItems', 'watchlistItems', 'watchHistory'];

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $search = trim($validated['q'] ?? '');

        $movies = Movie::query()
            ->withCount(self::USAGE_COUNTS)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', '%'.$search.'%');

                    if (ctype_digit($search)) {
                        $query->orWhere('tmdb_id', (int) $search);
                    }
                });
            })
            ->orderBy('title')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.movies.index', [
            'movies' => $movies,
            'search' => $search,
        ]);
    }

    public function edit(Movie $movie): View
    {
        $movie->loadCount(self::USAGE_COUNTS);

        return view('admin.movies.edit', ['movie' => $movie]);
    }

    public function update(Request $request, Movie $movie): RedirectResponse
    {
        // tmdb_id is deliberately not editable: it links the row to TMDB.
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'overview' => ['nullable', 'string', 'max:5000'],
            'release_date' => ['nullable', 'date'],
            'runtime' => ['nullable', 'integer', 'between:1,1000'],
            'poster_path' => ['nullable', 'string', 'max:255'],
            'trailer_url' => ['nullable', 'url:http,https', 'max:255'],
        ]);

        $movie->update($validated);

        return redirect()
            ->route('admin.movies.index')
            ->with('status', __('":title" was updated.', ['title' => $movie->title]));
    }

    public function destroy(Request $request, Movie $movie): RedirectResponse
    {
        $request->validate([
            'confirm_delete' => ['required', 'accepted'],
        ]);

        $title = $movie->title;

        // Foreign keys remove the movie's reviews, list entries, watchlist items,
        // history and credits. Movie nights keep existing and just lose the movie.
        DB::transaction(fn () => $movie->delete());

        return redirect()
            ->route('admin.movies.index')
            ->with('status', __('":title" and its related records were deleted.', ['title' => $title]));
    }
}
