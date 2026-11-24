<?php

namespace Tests\Unit;

use App\Services\YearStatsService;
use PHPUnit\Framework\TestCase;

/** S3-21: streak and hours calculations. */
class YearStatsServiceTest extends TestCase
{
    public function test_longest_streak_of_consecutive_days(): void
    {
        $this->assertSame(
            ['days' => 3, 'from' => '2026-11-08', 'to' => '2026-11-10'],
            YearStatsService::longestStreak(['2026-01-05', '2026-11-08', '2026-11-09', '2026-11-10', '2026-11-15']),
        );
    }

    public function test_streak_crosses_month_ends_and_keeps_the_first_longest_run(): void
    {
        $this->assertSame(
            ['days' => 2, 'from' => '2026-01-31', 'to' => '2026-02-01'],
            YearStatsService::longestStreak(['2026-01-31', '2026-02-01', '2026-03-10', '2026-03-11']),
        );
    }

    public function test_streak_of_empty_and_single_day(): void
    {
        $this->assertSame(['days' => 0, 'from' => null, 'to' => null], YearStatsService::longestStreak([]));
        $this->assertSame(1, YearStatsService::longestStreak(['2026-05-01'])['days']);
    }

    public function test_hours_are_rounded_to_one_decimal(): void
    {
        $this->assertSame(37.5, YearStatsService::hours(2250));
        $this->assertSame(1.5, YearStatsService::hours(90));
        $this->assertSame(2.3, YearStatsService::hours(137));
        $this->assertSame(0.0, YearStatsService::hours(0));
    }
}
