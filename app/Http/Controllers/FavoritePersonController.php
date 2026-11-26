<?php

namespace App\Http\Controllers;

use App\Exceptions\TmdbPersonNotFoundException;
use App\Services\LocalPersonService;
use App\Services\RecommendationService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** Favourite actors and directors from their person page (S3-16). */
class FavoritePersonController extends Controller
{
    /** Maximum favourite people a member may keep (FR-3, AC-5). */
    private const MAX_FAVORITE_PEOPLE = 20;

    public function store(Request $request, int $tmdbId, LocalPersonService $localPeople): RedirectResponse
    {
        $user = $request->user();

        try {
            // Saves the person locally the first time; reuses the saved row afterwards (BR-3).
            $person = $localPeople->findOrCreate($tmdbId);
        } catch (TmdbPersonNotFoundException) {
            abort(404, __('This person could not be found.'));
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);

            return back()->with('favorite_error', __('This person could not be added right now. Please try again later.'));
        }

        // Written through the user relation, never from a request-supplied user id (BR-2).
        if ($user->favoritePeople()->where('people.id', $person->id)->exists()) {
            return back()->with('favorite_status', __(':name is already in your favourites.', ['name' => $person->name]));
        }

        if ($user->favoritePeople()->count() >= self::MAX_FAVORITE_PEOPLE) {
            return back()->with('favorite_error', __('You can only have 20 favourite people. Remove one before adding another.'));
        }

        $user->favoritePeople()->syncWithoutDetaching([$person->id]);

        // Favourite people feed "For you" (S3-17, FR-7).
        RecommendationService::forgetFor($user);

        return back()->with('favorite_status', __(':name added to your favourites.', ['name' => $person->name]));
    }

    public function destroy(Request $request, int $tmdbId): RedirectResponse
    {
        $user = $request->user();

        $person = $user->favoritePeople()->where('tmdb_id', $tmdbId)->first();

        if (! $person) {
            return back()->with('favorite_status', __('This person was not in your favourites.'));
        }

        $user->favoritePeople()->detach($person->id);

        RecommendationService::forgetFor($user);

        return back()->with('favorite_status', __(':name removed from your favourites.', ['name' => $person->name]));
    }
}
