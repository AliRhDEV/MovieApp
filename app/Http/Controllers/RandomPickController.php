<?php

namespace App\Http\Controllers;

use App\Models\MovieList;
use App\Services\RandomPickService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** "Pick for me": one random movie from the watchlist or a list (S3-38). */
class RandomPickController extends Controller
{
    public function show(Request $request, RandomPickService $picker): View
    {
        $validated = $request->validate([
            'source' => ['required', Rule::in(['watchlist', 'list'])],
            'list_id' => ['required_if:source,list', 'integer'],
            'genre' => ['nullable', 'integer', Rule::in(array_keys(config('movies.genres')))],
            'max_runtime' => ['nullable', 'integer', 'between:60,300'],
            'rewatch' => ['nullable', 'boolean'],
            'exclude' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        $list = null;

        if ($validated['source'] === 'list') {
            // findOrFail: an unknown list id is a 404, same as everywhere else in the app.
            $list = MovieList::findOrFail($validated['list_id']);
            Gate::authorize('view', $list);
        }

        $genre = $validated['genre'] ?? null;
        $maxRuntime = $validated['max_runtime'] ?? null;
        $rewatch = $request->boolean('rewatch');

        $movie = $picker->pick($user, $list, [
            'genre' => $genre,
            'max_runtime' => $maxRuntime,
            'rewatch' => $rewatch,
            'exclude' => $validated['exclude'] ?? null,
        ]);

        // Only meaningful for the watchlist source: lets the view offer "Mark as watched".
        $watchlistItemId = $movie && $validated['source'] === 'watchlist'
            ? $user->watchlistItems()->where('movie_id', $movie->id)->value('id')
            : null;

        return view('pick.show', [
            'movie' => $movie,
            'source' => $validated['source'],
            'list' => $list,
            'genre' => $genre,
            'maxRuntime' => $maxRuntime,
            'rewatch' => $rewatch,
            'watchlistItemId' => $watchlistItemId,
        ]);
    }
}
