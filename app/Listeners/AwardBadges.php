<?php

namespace App\Listeners;

use App\Events\BadgeActivityOccurred;
use App\Models\User;
use App\Services\BadgeService;
use Illuminate\Contracts\Queue\ShouldQueue;

class AwardBadges implements ShouldQueue
{
    public function handle(BadgeActivityOccurred $event): void
    {
        $user = User::find($event->userId);
        if ($user !== null) {
            app(BadgeService::class)->evaluate($user, $event->trigger);
        }
    }
}
