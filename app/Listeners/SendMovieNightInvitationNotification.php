<?php

namespace App\Listeners;

use App\Events\MemberInvitedToMovieNight;
use App\Notifications\MovieNightInvited;
use Illuminate\Contracts\Queue\ShouldQueue;

/** S3-18 FR-1. */
class SendMovieNightInvitationNotification implements ShouldQueue
{
    public function handle(MemberInvitedToMovieNight $event): void
    {
        $invitee = $event->participant->user;

        if ($invitee === null || $invitee->is_blocked || $invitee->id === $event->participant->invited_by) {
            return;
        }

        $invitee->notify(new MovieNightInvited($event->participant));
    }
}
