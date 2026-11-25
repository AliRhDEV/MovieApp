<?php

namespace App\Events;

use App\Models\MovieNight;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Fired when the host cancels a movie night (S3-02). S3-18 listens to it for notifications. */
class MovieNightCancelled
{
    use Dispatchable, SerializesModels;

    public function __construct(public MovieNight $night, public User $cancelledBy) {}
}
