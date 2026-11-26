<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePreferencesRequest;
use App\Models\Genre;
use App\Services\RecommendationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The member's favourite genres and people (S3-16). Feeds "For you" (S3-17). */
class PreferencesController extends Controller
{
    /** Show the preferences page: all genres (mine ticked) and my favourite people. */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $myGenreIds = $user->favoriteGenres()->pluck('tmdb_id')->all();
        $favoritePeople = $user->favoritePeople()->orderBy('name')->get();

        return view('preferences.edit', [
            'genres' => config('movies.genres'),
            'myGenreIds' => $myGenreIds,
            'favoritePeople' => $favoritePeople,
        ]);
    }

    /** Save the member's favourite genres. */
    public function update(UpdatePreferencesRequest $request): RedirectResponse
    {
        $user = $request->user();

        $genreIds = collect($request->validated('genres', []))
            ->map(fn (int $tmdbId) => Genre::firstOrCreate(
                ['tmdb_id' => $tmdbId],
                ['name' => config("movies.genres.{$tmdbId}")]
            )->id);

        // Written through the user relation, never from a request-supplied user id (BR-2).
        $user->favoriteGenres()->sync($genreIds);

        if ($user->preferences_completed_at === null) {
            $user->forceFill(['preferences_completed_at' => now()])->save();
        }

        // Favourite genres feed "For you" (S3-17, FR-7).
        RecommendationService::forgetFor($user);

        return redirect()
            ->route('preferences.edit')
            ->with('status', __('Your preferences were saved.'));
    }

    /** Dismiss the "tell us what you like" banner without choosing genres (US-3). */
    public function skip(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->preferences_completed_at === null) {
            $user->forceFill(['preferences_completed_at' => now()])->save();
        }

        return back();
    }
}
