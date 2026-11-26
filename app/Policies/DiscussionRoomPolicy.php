<?php

namespace App\Policies;

use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who can do what in a discussion room (S3-11).
 * Laravel finds this policy automatically because it is named after the DiscussionRoom model.
 */
class DiscussionRoomPolicy
{
    /** Public rooms are open to every member; private rooms only to their members. Admins see every room. */
    public function view(User $user, DiscussionRoom $room): bool
    {
        return $room->is_public || $user->isAdmin() || $this->isMember($user, $room);
    }

    /** Only public rooms can be joined; private rooms are joined by invitation. */
    public function join(User $user, DiscussionRoom $room): bool
    {
        return $room->is_public;
    }

    /** Members can leave, except the creator of the room. */
    public function leave(User $user, DiscussionRoom $room): bool
    {
        return (int) $room->created_by !== $user->id && $this->isMember($user, $room);
    }

    /** Members post while the room is open. */
    public function post(User $user, DiscussionRoom $room): Response
    {
        if (! $this->isMember($user, $room)) {
            return Response::deny(__('Join this room to post messages.'));
        }

        if ($room->closed_at !== null) {
            return Response::deny(__('This room is closed.'));
        }

        return Response::allow();
    }

    /** Only the creator of a private room adds members. */
    public function manageMembers(User $user, DiscussionRoom $room): bool
    {
        return ! $room->is_public && (int) $room->created_by === $user->id;
    }

    /** Authors delete their own messages. */
    public function deleteMessage(User $user, DiscussionRoom $room, DiscussionMessage $message): bool
    {
        return (int) $message->user_id === $user->id;
    }

    private function isMember(User $user, DiscussionRoom $room): bool
    {
        return $room->members()->whereKey($user->id)->exists();
    }
}
