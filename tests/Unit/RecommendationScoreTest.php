<?php

namespace Tests\Unit;

use App\Services\RecommendationService;
use PHPUnit\Framework\TestCase;

class RecommendationScoreTest extends TestCase
{
    private function movie(array $overrides = []): array
    {
        return array_merge([
            'id' => 27205,
            'genre_ids' => [878, 28],
            'vote_average' => 8.0,
            'popularity' => 40.0,
        ], $overrides);
    }

    public function test_score_combines_sources_genre_match_rating_and_popularity(): void
    {
        // 3*2 (two sources) + 2 (favourite genre) + 8.0/2 + 40/50 = 6 + 2 + 4 + 0.8 = 12.8
        $score = RecommendationService::score($this->movie(), [
            'sourceCount' => 2,
            'favoriteGenreIds' => [878],
        ]);

        $this->assertEqualsWithDelta(12.8, $score, 0.0001);
    }

    public function test_no_favourite_genre_match_skips_the_bonus(): void
    {
        $score = RecommendationService::score($this->movie(['genre_ids' => [18]]), [
            'sourceCount' => 1,
            'favoriteGenreIds' => [878],
        ]);

        // 3*1 + 0 + 8.0/2 + 40/50 = 3 + 4 + 0.8 = 7.8
        $this->assertEqualsWithDelta(7.8, $score, 0.0001);
    }

    public function test_popularity_is_capped_at_100_before_scoring(): void
    {
        $withCappedPopularity = RecommendationService::score($this->movie(['popularity' => 500.0, 'genre_ids' => []]), [
            'sourceCount' => 0,
            'favoriteGenreIds' => [],
        ]);
        $atTheCap = RecommendationService::score($this->movie(['popularity' => 100.0, 'genre_ids' => []]), [
            'sourceCount' => 0,
            'favoriteGenreIds' => [],
        ]);

        $this->assertSame($atTheCap, $withCappedPopularity);
    }

    public function test_missing_fields_default_to_zero(): void
    {
        $score = RecommendationService::score([], ['sourceCount' => 0, 'favoriteGenreIds' => []]);

        $this->assertSame(0.0, $score);
    }

    public function test_more_sources_and_a_higher_rating_beat_a_single_source(): void
    {
        $strong = RecommendationService::score($this->movie(['vote_average' => 9.0]), [
            'sourceCount' => 3,
            'favoriteGenreIds' => [878],
        ]);
        $weak = RecommendationService::score($this->movie(['vote_average' => 6.0]), [
            'sourceCount' => 1,
            'favoriteGenreIds' => [],
        ]);

        $this->assertGreaterThan($weak, $strong);
    }

    public function test_score_is_deterministic_for_the_same_inputs(): void
    {
        $movie = $this->movie();
        $context = ['sourceCount' => 2, 'favoriteGenreIds' => [878, 18]];

        $this->assertSame(
            RecommendationService::score($movie, $context),
            RecommendationService::score($movie, $context)
        );
    }
}
