<?php

namespace App\Listeners;

use App\Events\MovieNightCancelled;
use App\Notifications\MovieNightCancelledNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/** S3-18 FR-5: all participants except the host who cancelled. */
class SendMovieNightCancelledNotification implements ShouldQueue
{
    public function handle(MovieNightCancelled $event): void
    {
        $night = $event->night;

        $recipients = $night->participants()
            ->where('user_id', '<>', $event->cancelledBy->id)
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter(fn ($user) => $user !== null && ! $user->is_blocked);

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new MovieNightCancelledNotification($night, $event->cancelledBy));
    }
}
