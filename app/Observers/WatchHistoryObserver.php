<?php

namespace App\Observers;

use App\Events\BadgeActivityOccurred;
use App\Models\WatchHistory;

class WatchHistoryObserver
{
    public function created(WatchHistory $history): void
    {
        event(new BadgeActivityOccurred($history->user_id, 'watched'));
    }
}
