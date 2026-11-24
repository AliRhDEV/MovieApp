<?php

namespace App\Support;

final class Sentiment
{
    public const POSITIVE = 'positive';

    public const NEUTRAL = 'neutral';

    public const NEGATIVE = 'negative';

    public const LABELS = [
        self::POSITIVE => 'Positive',
        self::NEUTRAL => 'Neutral',
        self::NEGATIVE => 'Negative',
    ];

    public const ICONS = [
        self::POSITIVE => '🙂',
        self::NEUTRAL => '😐',
        self::NEGATIVE => '🙁',
    ];
}
