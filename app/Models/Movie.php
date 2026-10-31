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
        'backdrop_path',
        'trailer_url',
        'original_language',
        'tmdb_vote_count',
        'tmdb_popularity',
    ];

    protected function casts(): array
    {
        return [
            'release_date' => 'date',
            'runtime' => 'integer',
            'tmdb_vote_average' => 'decimal:1',
            'tmdb_vote_count' => 'integer',
            'tmdb_popularity' => 'decimal:3',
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
        return $this->belongsToMany(User::class, 'watchlist_items')->withPivot('watched_at')->withTimestamps();
    }

    public function credits(): HasMany
    {
        return $this->hasMany(MovieCredit::class);
    }

    public function people(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'movie_credits')
            ->withPivot(['id', 'credit_type', 'character_name', 'cast_order', 'tmdb_credit_id'])
            ->withTimestamps();
    }

    public function movieListItems(): HasMany
    {
        return $this->hasMany(MovieListItem::class);
    }

    public function movieNightCandidates(): HasMany
    {
        return $this->hasMany(MovieNightCandidate::class);
    }

    public function selectedForMovieNights(): HasMany
    {
        return $this->hasMany(MovieNight::class, 'selected_movie_id');
    }

    public function discussionRooms(): HasMany
    {
        return $this->hasMany(DiscussionRoom::class);
    }

    public function calendarSyncEvents(): HasMany
    {
        return $this->hasMany(CalendarSyncEvent::class);
    }
}
