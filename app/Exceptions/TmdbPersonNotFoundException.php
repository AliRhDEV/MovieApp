<?php

namespace App\Exceptions;

use RuntimeException;

/** Thrown when TMDB has no person with the requested id. */
class TmdbPersonNotFoundException extends RuntimeException
{
    public static function forId(int $tmdbId): self
    {
        return new self("No TMDB person was found with id {$tmdbId}.");
    }
}
