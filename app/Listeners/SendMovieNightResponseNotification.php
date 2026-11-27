<?php

namespace App\Listeners;

use App\Events\MovieNightResponseChanged;
use App\Notifications\MovieNightResponse;
use App\Support\ParticipantResponse;
use Illuminate\Contracts\Queue\ShouldQueue;

/** S3-18 FR-2: the host only, and only for accepted or declined, never maybe or pending. */
class SendMovieNightResponseNotification implements ShouldQueue
{
    public function handle(MovieNightResponseChanged $event): void
    {
        $participant = $event->participant;

        if (! in_array($participant->response, [ParticipantResponse::ACCEPTED, ParticipantResponse::DECLINED], true)) {
            return;
        }

        $night = $participant->movieNight;
        $host = $night->host;

        if ($host === null || $host->is_blocked || $host->id === $participant->user_id) {
            return;
        }

        $host->notify(new MovieNightResponse($participant));
    }
}
