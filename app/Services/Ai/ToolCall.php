<?php

namespace App\Services\Ai;

/** The model asked for one tool with these arguments. Nothing has run: it is only a request. */
final class ToolCall
{
    /** @param array<string, mixed> $arguments */
    public function __construct(
        public readonly string $name,
        public readonly array $arguments,
    ) {}
}
