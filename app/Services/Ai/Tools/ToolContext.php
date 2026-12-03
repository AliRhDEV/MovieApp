<?php

namespace App\Services\Ai\Tools;

/** The movies on the member's screen (the S4-21 answer), so «the second one» has a meaning. */
final class ToolContext
{
    /** @param list<array{tmdb_id: int, title: string, year: ?string, poster_path: ?string}> $movies */
    public function __construct(public readonly array $movies = []) {}

    /** The picks of an answer from AiMovieAssistant::result(), in the order the page shows them. */
    public static function fromAnswer(?array $answer): self
    {
        $picks = array_filter($answer['picks'] ?? [], fn ($movie) => is_array($movie) && isset($movie['id'], $movie['title']));

        return new self(array_values(array_map(fn (array $movie) => MovieResolver::fromTmdb($movie), $picks)));
    }

    public function pick(int $number): ?array
    {
        return $number >= 1 ? ($this->movies[$number - 1] ?? null) : null;
    }

    /** What the model may see: number, title and year. Never overviews, reasons or reviews. */
    public function numbered(): array
    {
        return array_map(
            fn (array $movie, int $index) => ['number' => $index + 1, 'title' => $movie['title'], 'year' => $movie['year']],
            $this->movies,
            array_keys($this->movies),
        );
    }
}
