<?php

namespace App\Notifications;

use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use Illuminate\Notifications\Notification;

/**
 * "N new messages in Room" — stored in the notifications table (S3-18 FR-6).
 * The anti-flood update (FR-7) bumps an existing row's count directly rather than
 * creating a new notification through this class; see SendDiscussionMessageNotification.
 */
class DiscussionMessageNotification extends Notification
{
    public function __construct(private DiscussionRoom $room, private DiscussionMessage $message) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'discussion_message',
            'actor_id' => $this->message->user_id,
            'actor_name' => $this->message->user?->name,
            'room_id' => $this->room->id,
            'room_name' => $this->room->name,
            'count' => 1,
            'url' => route('discussions.show', $this->room, false),
        ];
    }
}
