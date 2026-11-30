<?php

namespace Tests\Unit;

use App\Services\Ai\AiGateway;
use App\Services\AiMovieAssistant;
use PHPUnit\Framework\TestCase;

/** S4-21 FR-2, FR-4, FR-10, BR-1: whatever the model answers, only clean values get through. */
class AiOutputValidationTest extends TestCase
{
    private const GENRES = [28 => 'Action', 35 => 'Comedy', 878 => 'Science Fiction'];

    public function test_filters_keep_only_known_genres_and_sane_values(): void
    {
        $filters = AiMovieAssistant::validFilters([
            'genres' => ['science fiction', 'Comedy', 'Space Opera', 42, 'Action', 'Comedy'],
            'year_from' => 2020,
            'year_to' => '1999',
            'max_runtime' => 10000,
            'keywords' => ['twist', '', 7, 'a', 'b', 'c', 'd', 'e'],
            'similar_to' => ['Inception', str_repeat('x', 150)],
            'mood' => ['not', 'a', 'string'],
        ], self::GENRES);

        $this->assertSame([878, 35, 28], $filters['genre_ids']);
        $this->assertSame([1999, 2020], [$filters['year_from'], $filters['year_to']]); // swapped
        $this->assertNull($filters['max_runtime']);
        $this->assertSame(['twist', 'a', 'b', 'c', 'd'], $filters['keywords']);
        $this->assertSame(100, mb_strlen($filters['similar_to'][1]));
        $this->assertSame('', $filters['mood']);
        $this->assertFalse($filters['off_topic']);
    }

    public function test_filters_without_the_asked_shape_are_invalid(): void
    {
        $this->assertNull(AiMovieAssistant::validFilters(['movies' => ['Shrek']], self::GENRES));
        $this->assertNull(AiMovieAssistant::validFilters(['genres' => 'Comedy'], self::GENRES));
    }

    public function test_out_of_range_years_and_runtime_are_ignored(): void
    {
        $filters = AiMovieAssistant::validFilters(['genres' => [], 'year_from' => 1200, 'year_to' => 'soon', 'max_runtime' => '95'], self::GENRES);

        $this->assertNull($filters['year_from']);
        $this->assertNull($filters['year_to']);
        $this->assertSame(95, $filters['max_runtime']);
    }

    public function test_br1_picks_outside_the_candidates_are_dropped(): void
    {
        $picks = AiMovieAssistant::validPicks(['picks' => [
            ['tmdb_id' => 999, 'reason' => 'Invented'],
            ['tmdb_id' => '11', 'reason' => '  Close to Inception.  '],
            ['tmdb_id' => 11, 'reason' => 'Duplicate'],
            ['tmdb_id' => 12, 'reason' => ''],
            ['tmdb_id' => 13],
            'garbage',
            ['tmdb_id' => 14, 'reason' => str_repeat('a', 400)],
        ]], [11, 12, 13, 14], 6);

        $this->assertSame([11, 14], array_column($picks, 'tmdb_id'));
        $this->assertSame('Close to Inception.', $picks[0]['reason']);
        $this->assertLessThanOrEqual(223, mb_strlen($picks[1]['reason']));
    }

    public function test_picks_are_capped_and_an_empty_answer_is_invalid(): void
    {
        $many = ['picks' => array_map(fn ($id) => ['tmdb_id' => $id, 'reason' => 'ok'], range(1, 10))];

        $this->assertCount(6, AiMovieAssistant::validPicks($many, range(1, 10), 6));
        $this->assertNull(AiMovieAssistant::validPicks(['picks' => [['tmdb_id' => 50, 'reason' => 'x']]], [1, 2], 6));
        $this->assertNull(AiMovieAssistant::validPicks(['answer' => 'Shrek'], [1, 2], 6));
    }

    public function test_json_is_read_with_or_without_a_code_fence(): void
    {
        $this->assertSame(['a' => 1], AiGateway::decode('{"a": 1}'));
        $this->assertSame(['a' => 1], AiGateway::decode("```json\n{\"a\": 1}\n```"));
        $this->assertNull(AiGateway::decode('Sure! Here are some movies.'));
        $this->assertNull(AiGateway::decode('"just a string"'));
    }
}
