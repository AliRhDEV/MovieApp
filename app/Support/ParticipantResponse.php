<?php

namespace App\Support;

final class ParticipantResponse
{
    public const PENDING = 'pending';

    public const ACCEPTED = 'accepted';

    public const MAYBE = 'maybe';

    public const DECLINED = 'declined';

    public const VALUES = [self::PENDING, self::ACCEPTED, self::MAYBE, self::DECLINED];
}
