<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** «What members say» for one movie, cached until its reviews change (S4-21 FR-6, FR-7). */
class MovieReviewSummary extends Model
{
    protected $fillable = ['movie_id', 'summary', 'liked', 'disliked', 'review_count', 'reviews_hash', 'is_stale'];

    protected function casts(): array
    {
        return [
            'liked' => 'array',
            'disliked' => 'array',
            'review_count' => 'integer',
            'is_stale' => 'boolean',
        ];
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }
}
