<?php

namespace App\Services\Ai\Tools;

/** What prepare() hands back: the card's question, the checked arguments, what the card shows. */
final class PreparedAction
{
    public function __construct(
        public readonly string $summary,
        public readonly array $arguments,
        public readonly array $details = [],
    ) {}
}
