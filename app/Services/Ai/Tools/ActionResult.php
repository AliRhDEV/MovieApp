<?php

namespace App\Services\Ai\Tools;

/** What execute() hands back: the success message and where to see the result. */
final class ActionResult
{
    public function __construct(
        public readonly string $message,
        public readonly ?string $url = null,
    ) {}
}
