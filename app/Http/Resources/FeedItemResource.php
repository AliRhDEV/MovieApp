<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** One entry of the feed: a review or a public list by someone the member follows (S4-06). */
class FeedItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        ['type' => $type, 'at' => $at, 'item' => $item] = $this->resource;

        return [
            'type' => $type,
            'at' => $at?->toIso8601String(),
            'review' => $this->when($type === 'review', fn () => new ReviewResource($item)),
            'list' => $this->when($type === 'list', fn () => new ListResource($item)),
        ];
    }
}
