<?php

namespace Tests\Unit;

use App\Services\FollowSuggestionService;
use PHPUnit\Framework\TestCase;

/** S3-24: score formula and reason priority. */
class FollowSuggestionScoreTest extends TestCase
{
    public function test_score_weights_mutuals_genres_and_activity(): void
    {
        $this->assertSame(3, FollowSuggestionService::score(1, 0, false));
        $this->assertSame(2, FollowSuggestionService::score(0, 1, false));
        $this->assertSame(1, FollowSuggestionService::score(0, 0, true));
        $this->assertSame(3 * 2 + 2 * 1 + 1, FollowSuggestionService::score(2, 1, true));
    }

    public function test_shared_genres_count_at_most_three(): void
    {
        $this->assertSame(6, FollowSuggestionService::score(0, 3, false));
        $this->assertSame(6, FollowSuggestionService::score(0, 7, false));
    }

    public function test_reason_takes_the_strongest_component(): void
    {
        $this->assertSame('Followed by Demo User 02', FollowSuggestionService::reason(1, 'Demo User 02', 2, 'Drama', true));
        $this->assertSame('Followed by Anna and 1 other', FollowSuggestionService::reason(2, 'Anna', 0, null, false));
        $this->assertSame('Followed by Anna and 4 others', FollowSuggestionService::reason(5, 'Anna', 0, null, false));
        $this->assertSame('Also likes Science Fiction', FollowSuggestionService::reason(0, null, 1, 'Science Fiction', true));
        $this->assertSame('Active reviewer', FollowSuggestionService::reason(0, null, 0, null, true));
        $this->assertSame('Popular member', FollowSuggestionService::reason(0, null, 0, null, false));
    }
}
