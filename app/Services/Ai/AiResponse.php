<?php

namespace App\Services\Ai;

/** The raw text a model answered with, and what it cost. */
final class AiResponse
{
    public function __construct(
        public readonly string $text,
        public readonly int $inputTokens = 0,
        public readonly int $outputTokens = 0,
    ) {}
}
