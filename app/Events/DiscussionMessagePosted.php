<?php

namespace App\Events;

use App\Models\DiscussionMessage;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Fired after a member posts in a discussion room (S3-11). S3-18 listens to it for notifications. */
class DiscussionMessagePosted
{
    use Dispatchable, SerializesModels;

    public function __construct(public DiscussionMessage $message) {}
}
