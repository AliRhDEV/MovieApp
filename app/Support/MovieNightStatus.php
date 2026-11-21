<?php

namespace App\Support;

final class MovieNightStatus
{
    public const PLANNING = 'planning';

    public const VOTING = 'voting';

    public const CONFIRMED = 'confirmed';

    public const CANCELLED = 'cancelled';

    public const VALUES = [self::PLANNING, self::VOTING, self::CONFIRMED, self::CANCELLED];
}
