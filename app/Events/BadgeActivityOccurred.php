<?php

namespace App\Events;

class BadgeActivityOccurred
{
    public function __construct(public int $userId, public string $trigger)
    {
    }
}
