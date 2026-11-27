<?php

namespace App\Services;

use App\Exceptions\TmdbPersonNotFoundException;
use App\Models\Person;
use Illuminate\Http\Client\RequestException;

class LocalPersonService
{
    public function __construct(private MovieApiService $movieApi) {}

    /**
     * Return the local person for a TMDB id.
     * TMDB is only called the first time; after that the saved row is reused.
     */
    public function findOrCreate(int $tmdbId): Person
    {
        if ($tmdbId <= 0) {
            throw TmdbPersonNotFoundException::forId($tmdbId);
        }

        // 1. Already saved? Return it without calling TMDB.
        $existing = Person::where('tmdb_id', $tmdbId)->first();

        if ($existing) {
            return $existing;
        }

        // 2. Not saved yet: fetch it from TMDB.
        try {
            $data = $this->movieApi->inLocale('en')->getPerson($tmdbId);
        } catch (RequestException $e) {
            if ($e->response->status() === 404) {
                throw TmdbPersonNotFoundException::forId($tmdbId);
            }

            throw $e;
        }

        // 3. Save the person (same idea as LocalMovieService for movies).
        return Person::firstOrCreate(
            ['tmdb_id' => $tmdbId],
            [
                'name' => $data['name'] ?? 'Unknown',
                'profile_path' => $data['profile_path'] ?? null,
            ]
        );
    }
}
