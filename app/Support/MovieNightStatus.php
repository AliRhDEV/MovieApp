<?php

namespace App\Support;

/** Movie night status keys (stored in movie_nights.status) and their labels. */
final class MovieNightStatus
{
    public const PLANNING = 'planning';

    public const VOTING = 'voting';

    public const CONFIRMED = 'confirmed';

    public const CANCELLED = 'cancelled';

    public const VALUES = [self::PLANNING, self::VOTING, self::CONFIRMED, self::CANCELLED];

    /** The only place the English labels live (S3-02 BR-1). */
    public const LABELS = [
        self::PLANNING => 'Planning',
        self::VOTING => 'Voting',
        self::CONFIRMED => 'Confirmed',
        self::CANCELLED => 'Cancelled',
    ];

    /** Theme badge class for each status pill. */
    public const BADGES = [
        self::PLANNING => 'badge-accent',
        self::VOTING => 'badge-public',
        self::CONFIRMED => 'badge-success',
        self::CANCELLED => 'badge-danger',
    ];

    /** Statuses in which the host may still edit the night (S3-02 FR-3). */
    public const EDITABLE = [self::PLANNING, self::VOTING];

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? ucfirst($status);
    }
}
