<?php

namespace App\Services\Ai;

/** A provider's answer when tools were offered: optional text, the tool calls, and the cost. */
final class AiToolResponse
{
    /** @param list<ToolCall> $calls */
    public function __construct(
        public readonly string $text,
        public readonly array $calls,
        public readonly int $inputTokens = 0,
        public readonly int $outputTokens = 0,
    ) {}
}
