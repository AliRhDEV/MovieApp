<?php

namespace App\Notifications;

use App\Models\MovieList;
use Illuminate\Notifications\Notification;

/** "X added you as an editor to List" — stored in the notifications table (S3-36 FR-6). */
class ListCollaborationInvited extends Notification
{
    public function __construct(private MovieList $list) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $owner = $this->list->user;

        return [
            'kind' => 'list_collaboration_invited',
            'actor_id' => $owner?->id,
            'actor_name' => $owner?->name,
            'list_id' => $this->list->id,
            'list_title' => $this->list->title,
            'url' => route('lists.show', $this->list, false),
        ];
    }
}
