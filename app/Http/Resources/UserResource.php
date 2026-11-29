<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A member (S4-06 FR-4). The e-mail and the privacy settings are only shown to the
 * member themself, never on another member's reviews or lists (BR-1, BR-3).
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isMe = $request->user()?->is($this->resource) === true;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'avatarUrl' => $this->avatar_path ? asset('storage/'.$this->avatar_path) : null,
            'profileUrl' => route('users.show', $this->id),
            $this->mergeWhen($isMe, fn () => [
                'email' => $this->email,
                'bio' => $this->bio,
                'isProfilePublic' => (bool) $this->is_profile_public,
                'showActivity' => (bool) $this->show_activity,
                'memberSince' => $this->created_at?->toIso8601String(),
            ]),
        ];
    }
}
