<?php

namespace Tests\Unit;

use App\Services\ActivityHeatmapService;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class ActivityHeatmapServiceTest extends TestCase
{
    public function test_level_thresholds(): void
    {
        $expected = [0 => 0, 1 => 1, 2 => 2, 3 => 2, 4 => 3, 6 => 3, 7 => 4, 50 => 4];

        foreach ($expected as $count => $level) {
            $this->assertSame($level, ActivityHeatmapService::level($count), "count {$count}");
        }
    }

    public function test_grid_has_53_monday_first_weeks_for_365_days(): void
    {
        // 13 Nov 2025 (Thursday) to 12 Nov 2026 (Thursday).
        $days = [];
        for ($day = CarbonImmutable::parse('2025-11-13'); $day->toDateString() <= '2026-11-12'; $day = $day->addDay()) {
            $days[$day->toDateString()] = 0;
        }

        $weeks = ActivityHeatmapService::weeks($days);

        $this->assertCount(53, $weeks);
        foreach ($weeks as $week) {
            $this->assertCount(7, $week);
        }

        // First week: Mon 10 – Wed 12 Nov 2025 are before the range; Thursday is row 3.
        $this->assertNull($weeks[0][0]);
        $this->assertNull($weeks[0][2]);
        $this->assertSame('2025-11-13', $weeks[0][3]['date']);

        // Last week: today (Thursday) is row 3; Friday to Sunday are in the future.
        $this->assertSame('2026-11-12', $weeks[52][3]['date']);
        $this->assertNull($weeks[52][4]);
        $this->assertNull($weeks[52][6]);

        $this->assertSame(365, collect($weeks)->flatten(1)->filter()->count());
    }
}
