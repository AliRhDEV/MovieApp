<?php

namespace Tests\Unit;

use App\Services\SentimentAnalyzer;
use Tests\TestCase;

class SentimentAnalyzerTest extends TestCase
{
    public function test_example_reviews_and_rating_fallback(): void
    {
        $analyzer = app(SentimentAnalyzer::class);
        foreach ([
            ['A masterpiece, brilliant acting and a beautiful score.', 5, 'positive'],
            ['Not good. Boring and too long.', 2, 'negative'],
            ['Not bad at all, actually great fun.', 4, 'positive'],
            ['It was okay.', 3, 'neutral'],
            [null, 1, 'negative'],
            ['Pas mal, vraiment excellent.', 4, 'positive'],
            ['Boring, dull, awful... 😞 but not terrible', 3, 'negative'],
        ] as [$body, $rating, $expected]) {
            $this->assertSame($expected, $analyzer->analyze($body, $rating), $body ?? '(empty)');
            $this->assertSame($expected, $analyzer->analyze($body, $rating));
        }
    }
}
