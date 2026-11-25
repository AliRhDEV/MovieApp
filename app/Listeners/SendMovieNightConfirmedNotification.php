<?php

namespace App\Listeners;

use App\Events\MovieNightConfirmed;
use App\Notifications\MovieNightConfirmedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/** S3-18 FR-4: all participants except the host. */
class SendMovieNightConfirmedNotification implements ShouldQueue
{
    public function handle(MovieNightConfirmed $event): void
    {
        $night = $event->night;

        $recipients = $night->participants()
            ->where('user_id', '<>', $night->host_user_id)
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter(fn ($user) => $user !== null && ! $user->is_blocked);

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new MovieNightConfirmedNotification($night));
    }
}
