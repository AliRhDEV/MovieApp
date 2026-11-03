<?php

namespace App\Exceptions;

use RuntimeException;

/** Thrown when TMDB has no movie with the requested id. */
class TmdbMovieNotFoundException extends RuntimeException
{
    public static function forId(int $tmdbId): self
    {
        return new self("No TMDB movie was found with id {$tmdbId}.");
    }
}
