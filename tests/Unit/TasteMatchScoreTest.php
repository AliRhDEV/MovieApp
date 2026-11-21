<?php

namespace Tests\Unit;

use App\Services\TasteMatchService;
use PHPUnit\Framework\TestCase;

class TasteMatchScoreTest extends TestCase
{
    public function test_example_score_and_symmetry(): void
    {
        $pairs = [[5, 5], [4, 5], [2, 4]];
        $expected = TasteMatchService::score($pairs, [1, 2], [1, 3], [1, 2], [1, 2, 3, 4, 5]);

        $this->assertSame(59, $expected);
        $this->assertSame($expected, TasteMatchService::score(
            array_map(fn ($pair) => [$pair[1], $pair[0]], $pairs),
            [1, 3], [1, 2], [1, 2, 3, 4, 5], [1, 2]
        ));
    }

    public function test_skipped_signals_renormalize_and_empty_data_has_no_score(): void
    {
        $this->assertSame(36, TasteMatchService::score(
            [[5, 1], [4, 1]], [1, 2], [1, 3], [1, 2], [1, 2, 3, 4, 5]
        ));
        $this->assertNull(TasteMatchService::score([], [], [], [], []));
        $this->assertSame(0, TasteMatchService::score([], [1], [2], [], []));
        $this->assertSame(100, TasteMatchService::score([[5, 5], [4, 4], [3, 3]], [], [], [], []));
    }
}
