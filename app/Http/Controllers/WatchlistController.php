<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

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
            ->with('status', "{$title} was removed from your watchlist.");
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

        return redirect()
            ->route('watchlist.index')
            ->with('status', "{$watchlistItem->movie->title} was marked as watched.");
    }
}