<?php

namespace App\Observers;

use App\Events\BadgeActivityOccurred;
use App\Models\MovieList;

class MovieListObserver
{
    public function saved(MovieList $list): void
    {
        if ($list->is_public) {
            event(new BadgeActivityOccurred($list->user_id, 'list'));
        }
    }
}
