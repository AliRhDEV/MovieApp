<?php

namespace App\Http\Resources;

use App\Models\MovieList;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A movie list (S4-06 FR-4).
 *
 * @mixin MovieList
 */
class ListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'isPublic' => (bool) $this->is_public,
            'moviesCount' => $this->whenCounted('movies'),
            'owner' => new UserResource($this->whenLoaded('user')),
            'url' => route('lists.show', $this->id),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
