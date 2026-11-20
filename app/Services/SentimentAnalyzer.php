<?php

namespace App\Services;

use App\Support\Sentiment;

class SentimentAnalyzer
{
    public function analyze(?string $body, int $rating): string
    {
        $text = mb_strtolower(str_replace('’', "'", $body ?? ''), 'UTF-8');
        preg_match_all("/[\p{L}']+/u", $text, $matches);
        $tokens = $matches[0];
        $positive = array_fill_keys(array_merge(config('sentiment.positive.en'), config('sentiment.positive.fr')), true);
        $negative = array_fill_keys(array_merge(config('sentiment.negative.en'), config('sentiment.negative.fr')), true);
        $negations = array_fill_keys(config('sentiment.negations'), true);
        $score = 0;

        foreach ($tokens as $index => $token) {
            $value = isset($positive[$token]) ? 1 : (isset($negative[$token]) ? -1 : 0);
            if ($value === 0) {
                continue;
            }
            for ($position = max(0, $index - 3); $position < $index; $position++) {
                if (isset($negations[$tokens[$position]]) || str_ends_with($tokens[$position], "n't")) {
                    $value *= -1;
                    break;
                }
            }
            $score += $value;
        }

        if ($score >= 2) {
            return Sentiment::POSITIVE;
        }
        if ($score <= -2) {
            return Sentiment::NEGATIVE;
        }

        return match (true) {
            $rating >= 4 => Sentiment::POSITIVE,
            $rating <= 2 => Sentiment::NEGATIVE,
            default => Sentiment::NEUTRAL,
        };
    }
}
