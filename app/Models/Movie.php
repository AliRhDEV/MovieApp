<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Movie extends Model
{
    use HasFactory;

    protected $fillable = [
        'tmdb_id',
        'title',
        'overview',
        'release_date',
        'runtime',
        'poster_path',
        'tmdb_vote_average',
    ];

    protected function casts(): array
    {
        return [
            'release_date' => 'date',
            'runtime' => 'integer',
            'tmdb_vote_average' => 'decimal:1',
        ];
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'movie_genre');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function watchlistItems(): HasMany
    {
        return $this->hasMany(WatchlistItem::class);
    }

    public function watchHistory(): HasMany
    {
        return $this->hasMany(WatchHistory::class);
    }

    public function watchlistedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'watchlist_items')->withTimestamps();
    }
}
