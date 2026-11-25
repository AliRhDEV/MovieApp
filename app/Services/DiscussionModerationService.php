<?php

namespace App\Services;

use App\Models\DiscussionMessage;
use App\Models\DiscussionRoom;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DiscussionModerationService
{
    public function setMessageHidden(DiscussionMessage $message, User $admin, bool $hidden): void
    {
        DB::transaction(function () use ($message, $admin, $hidden): void {
            $currentMessage = DiscussionMessage::query()
                ->lockForUpdate()
                ->findOrFail($message->getKey());

            if ($hidden && $currentMessage->is_hidden) {
                return;
            }

            $currentMessage->forceFill([
                'is_hidden' => $hidden,
                'hidden_by' => $admin->id,
                'hidden_at' => now(),
            ])->save();
        }, 3);
    }

    public function setRoomClosed(DiscussionRoom $room, User $admin, bool $closed): void
    {
        DB::transaction(function () use ($room, $admin, $closed): void {
            $currentRoom = DiscussionRoom::query()
                ->lockForUpdate()
                ->findOrFail($room->getKey());

            if ($closed && $currentRoom->closed_at !== null) {
                return;
            }

            $currentRoom->forceFill([
                'closed_at' => $closed ? now() : null,
                'closed_by' => $closed ? $admin->id : null,
            ])->save();
        }, 3);
    }
}
