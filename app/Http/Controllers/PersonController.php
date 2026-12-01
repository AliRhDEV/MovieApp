<?php

namespace App\Http\Controllers;

use App\Services\MovieApiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use RuntimeException;

/** Actor and crew pages, opened from a movie's cast list. Data comes live from TMDB. */
class PersonController extends Controller
{
    public function show(int $id, MovieApiService $movieApiService): Response
    {
        try {
            $person = $movieApiService->getPerson($id);
        } catch (RequestException $e) {
            report($e);
            $notFound = $e->response->status() === 404;

            return response()->view('people.show', [
                'person' => null,
                'error' => $notFound
                    ? __('This person could not be found.')
                    : __('This page is temporarily unavailable. Please try again later.'),
                // A TMDB outage is a normal page with a calm notice, not a server error (S4-18 FR-5).
                'unavailable' => ! $notFound,
            ], $notFound ? 404 : 200);
        } catch (ConnectionException|RuntimeException $e) {
            report($e);

            return response()->view('people.show', [
                'person' => null,
                'error' => __('This page is temporarily unavailable. Please try again later.'),
                'unavailable' => true,
            ]);
        }

        return response()->view('people.show', [
            'person' => $person,
            'born' => $this->bornText($person),
            'knownFor' => $this->knownFor($person),
            // One column read via the pivot, scoped to the signed-in user (S3-16).
            'isFavorite' => auth()->user()->favoritePeople()->where('tmdb_id', $id)->exists(),
            'error' => null,
        ]);
    }

    /**
     * Their most popular movies: acting roles for actors, otherwise crew work
     * (directors, writers). One entry per movie.
     */
    private function knownFor(array $person): array
    {
        $credits = $person['movie_credits'] ?? [];
        $isActor = ($person['known_for_department'] ?? 'Acting') === 'Acting';
        $list = $isActor ? ($credits['cast'] ?? []) : ($credits['crew'] ?? []);

        if (empty($list)) {
            $list = $isActor ? ($credits['crew'] ?? []) : ($credits['cast'] ?? []);
        }

        return collect($list)
            ->filter(fn (array $movie) => ! empty($movie['id']) && ! empty($movie['title']))
            ->unique('id')
            ->sortByDesc(fn (array $movie) => (float) ($movie['popularity'] ?? 0))
            ->take(18)
            ->map(fn (array $movie) => $movie + [
                // Shown under the title on the card: "as Cobb" for actors, "Director" for crew.
                'role' => ! empty($movie['character'])
                    ? __('as :character', ['character' => $movie['character']])
                    : ($movie['job'] ?? null),
            ])
            ->values()
            ->all();
    }

    /** "12 Nov 1974 in Los Angeles, California, USA (age 51)", or null when unknown. */
    private function bornText(array $person): ?string
    {
        if (empty($person['birthday'])) {
            return null;
        }

        try {
            $birthday = Carbon::parse($person['birthday']);
        } catch (\Throwable $e) {
            return null;
        }

        // Month names follow the interface language (S3-31 FR-6).
        $text = $birthday->translatedFormat('j M Y');

        if (! empty($person['place_of_birth'])) {
            $text = __(':date in :place', ['date' => $text, 'place' => $person['place_of_birth']]);
        }

        if (empty($person['deathday'])) {
            $text = __(':text (age :age)', ['text' => $text, 'age' => $birthday->age]);
        }

        return $text;
    }
}
