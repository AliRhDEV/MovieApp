<?php

namespace App\Events;

use App\Models\MovieNight;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MovieNightVotingOpened
{
    use Dispatchable, SerializesModels;

    public function __construct(public MovieNight $night) {}
}
