<?php

namespace App\Http\Resources;

use App\Models\WatchlistItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One movie in the member's watchlist (S4-06 FR-4).
 *
 * @mixin WatchlistItem
 */
class WatchlistItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'tmdbId' => $this->movie->tmdb_id,
            'title' => $this->movie->title,
            'addedAt' => $this->created_at?->toIso8601String(),
            'movie' => new MovieResource($this->movie),
        ];
    }
}
