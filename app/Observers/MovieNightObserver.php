<?php

namespace App\Observers;

use App\Events\BadgeActivityOccurred;
use App\Models\MovieNight;

class MovieNightObserver
{
    public function saved(MovieNight $night): void
    {
        if ($night->status === 'confirmed' && ($night->wasRecentlyCreated || $night->wasChanged('status'))) {
            event(new BadgeActivityOccurred($night->host_user_id, 'night_confirmed'));
        }
    }
}
