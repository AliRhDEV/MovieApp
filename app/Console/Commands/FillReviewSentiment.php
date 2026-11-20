<?php

namespace App\Console\Commands;

use App\Models\Review;
use App\Services\SentimentAnalyzer;
use App\Support\Sentiment;
use Illuminate\Console\Command;

class FillReviewSentiment extends Command
{
    protected $signature = 'reviews:sentiment {--force : Recalculate existing sentiment values}';

    protected $description = 'Fill missing (or all) review sentiment values without an external service';

    public function handle(SentimentAnalyzer $analyzer): int
    {
        $counts = array_fill_keys(array_keys(Sentiment::LABELS), 0);
        Review::query()
            ->when(! $this->option('force'), fn ($query) => $query->whereNull('sentiment'))
            ->chunkById(500, function ($reviews) use ($analyzer, &$counts): void {
                foreach ($reviews as $review) {
                    $sentiment = $analyzer->analyze($review->body, (int) $review->rating);
                    $review->newQuery()->whereKey($review->id)->update(['sentiment' => $sentiment]);
                    $counts[$sentiment]++;
                }
            });

        foreach ($counts as $sentiment => $count) {
            $this->info("{$sentiment}: {$count}");
        }

        return self::SUCCESS;
    }
}
