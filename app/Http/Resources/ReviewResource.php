<?php

namespace App\Http\Resources;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A review (S4-06 FR-4). «isHidden» is only shown to the review's author:
 * hidden reviews of other members are never returned (BR-3).
 *
 * @mixin Review
 */
class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'body' => $this->body,
            'hasSpoilers' => (bool) $this->has_spoilers,
            'sentiment' => $this->sentiment,
            'movie' => new MovieResource($this->whenLoaded('movie')),
            'author' => new UserResource($this->whenLoaded('user')),
            'isHidden' => $this->when($request->user()?->id === $this->user_id, fn () => (bool) $this->is_hidden),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
