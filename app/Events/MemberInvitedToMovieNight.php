<?php

namespace App\Events;

use App\Models\MovieNightParticipant;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** S3-18 can listen to this event to notify the invited member. */
class MemberInvitedToMovieNight
{
    use Dispatchable, SerializesModels;

    public function __construct(public MovieNightParticipant $participant) {}
}
