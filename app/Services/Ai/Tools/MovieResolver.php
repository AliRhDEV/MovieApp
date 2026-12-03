<?php

namespace App\Services\Ai\Tools;

use App\Exceptions\TmdbMovieNotFoundException;
use App\Models\Movie;
use App\Services\LocalMovieService;
use App\Services\MovieApiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Turns «the second one» or «Dune» into one real TMDB movie (final defense).
 * The model never gives a TMDB id: it gives a number on the screen or a title, and the app looks it up.
 */
final class MovieResolver
{
    public function __construct(
        private readonly MovieApiService $movies,
        private readonly LocalMovieService $localMovies,
    ) {}

    /** The schema the tools use to point at a movie. */
    public static function schema(): array
    {
        return [
            'pick' => ['type' => 'integer', 'description' => 'Number of the movie in <movies_on_screen>, starting at 1 ("the second one" = 2).'],
            'title' => ['type' => 'string', 'description' => 'Movie title, only when the movie is not on the screen.'],
            'year' => ['type' => 'integer', 'description' => 'Release year, only if the member said it.'],
        ];
    }

    /** @return array{tmdb_id: int, title: string, year: ?string, poster_path: ?string} */
    public function resolve(mixed $reference, ToolContext $context): array
    {
        $reference = is_array($reference) ? $reference : [];

        if (is_numeric($reference['pick'] ?? null)) {
            $number = (int) $reference['pick'];

            return $context->pick($number)
                ?? throw new ToolRejectedException(__('There is no movie number :number on your screen.', ['number' => $number]));
        }

        $title = is_string($reference['title'] ?? null) ? Str::limit(trim($reference['title']), 100, '') : '';
        if ($title === '') {
            throw new ToolRejectedException(__('Which movie do you mean?'));
        }
        $year = is_numeric($reference['year'] ?? null) ? (int) $reference['year'] : null;

        try {
            $results = $this->movies->searchMovies($title, 1, $year)['results'] ?? [];
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);

            throw new ToolRejectedException(__('Movies are temporarily unavailable. Please try again later.'));
        }

        $movie = collect(is_array($results) ? $results : [])
            ->first(fn ($movie) => is_array($movie) && isset($movie['id'], $movie['title']));

        if ($movie === null) {
            throw new ToolRejectedException(__('I could not find a movie called ":title".', ['title' => $title]));
        }

        return self::fromTmdb($movie);
    }

    /** The saved movie row, created from TMDB the first time (the same service the website uses). */
    public function local(int $tmdbId): Movie
    {
        try {
            return $this->localMovies->findOrCreate($tmdbId);
        } catch (TmdbMovieNotFoundException) {
            throw new ToolRejectedException(__('This movie could not be found.'));
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);

            throw new ToolRejectedException(__('Movies are temporarily unavailable. Please try again later.'));
        }
    }

    /** @return array{tmdb_id: int, title: string, year: ?string, poster_path: ?string} */
    public static function fromTmdb(array $movie): array
    {
        return [
            'tmdb_id' => (int) $movie['id'],
            'title' => (string) $movie['title'],
            'year' => substr((string) ($movie['release_date'] ?? ''), 0, 4) ?: null,
            'poster_path' => is_string($movie['poster_path'] ?? null) ? $movie['poster_path'] : null,
        ];
    }

    /** «Arrival (2016)» */
    public static function label(array $movie): string
    {
        return $movie['title'].(empty($movie['year']) ? '' : ' ('.$movie['year'].')');
    }
}
