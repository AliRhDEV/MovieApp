<?php

namespace App\Listeners;

use App\Events\MovieNightVotingOpened as MovieNightVotingOpenedEvent;
use App\Notifications\MovieNightVotingOpened;
use App\Support\ParticipantResponse;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/** S3-18 FR-3: accepted/maybe participants except the host. */
class SendVotingOpenedNotification implements ShouldQueue
{
    public function handle(MovieNightVotingOpenedEvent $event): void
    {
        $night = $event->night;

        $recipients = $night->participants()
            ->whereIn('response', [ParticipantResponse::ACCEPTED, ParticipantResponse::MAYBE])
            ->where('user_id', '<>', $night->host_user_id)
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter(fn ($user) => $user !== null && ! $user->is_blocked);

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new MovieNightVotingOpened($night));
    }
}
