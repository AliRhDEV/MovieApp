<?php

namespace App\Listeners;

use App\Events\DiscussionMessagePosted;
use App\Notifications\DiscussionMessageNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * S3-18 FR-6/FR-7: room members except the author. At most one unread notification
 * per member per room; a later message bumps its count instead of creating a new row.
 */
class SendDiscussionMessageNotification implements ShouldQueue
{
    public function handle(DiscussionMessagePosted $event): void
    {
        $message = $event->message;
        $room = $message->discussionRoom;

        $members = $room->members()
            ->where('users.id', '<>', $message->user_id)
            ->where('users.is_blocked', false)
            ->get();

        foreach ($members as $member) {
            $existing = $member->unreadNotifications()
                ->where('type', DiscussionMessageNotification::class)
                ->where('data->room_id', $room->id)
                ->first();

            if ($existing) {
                $data = $existing->data;
                $data['count'] = ($data['count'] ?? 1) + 1;
                $existing->forceFill(['data' => $data, 'updated_at' => now()])->save();

                continue;
            }

            $member->notify(new DiscussionMessageNotification($room, $message));
        }
    }
}
