<?php

namespace App\Observers;

use App\Events\BadgeActivityOccurred;
use App\Models\DiscussionMessage;

class DiscussionMessageObserver
{
    public function created(DiscussionMessage $message): void
    {
        event(new BadgeActivityOccurred($message->user_id, 'message'));
    }
}
